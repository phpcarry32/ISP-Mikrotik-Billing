<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\CustomersController;
use App\Livewire\CustomerList;
use App\Livewire\Reseller\ResellerCustomerList;
use App\Models\CollectionSummary;
use App\Models\CustomersInfo;
use App\Models\PPPSecrets;
use App\Models\Reseller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class CustomerListSecurityTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private const XSS = '<img src=x onerror=alert(1)>';

    private function staff(string ...$permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function reseller(string ...$permissions): Reseller
    {
        $user = $this->staff(...$permissions)->assignRole(Role::findOrCreate('Reseller', 'web'));

        return Reseller::create(['user_id' => $user->id, 'commission_percentage' => 10, 'balance' => 0, 'status' => 'active']);
    }

    private function listedIds(User $user, string $route): array
    {
        return collect($this->actingAs($user)->get(route($route, ['filter' => 'all']))->assertOk()->json('data'))->pluck('customer_unique_id')->all();
    }

    public function test_the_customer_datasource_is_scoped(): void
    {
        $reseller = $this->reseller('all-customer');
        $own = $this->customer(['reseller_id' => $reseller->id]);
        $other = $this->customer();

        $this->actingAs($this->staff('view-customer'))->get(route('customers.data', ['filter' => 'all']))->assertForbidden();
        $this->assertSame([$own->customer_unique_id], $this->listedIds($reseller->user, 'customers.data'));
        $this->assertEqualsCanonicalizing([$own->customer_unique_id, $other->customer_unique_id], $this->listedIds($this->staff('all-customer'), 'customers.data'));
    }

    public function test_search_cannot_leave_the_reseller_scope(): void
    {
        $reseller = $this->reseller();
        $own = $this->customer(['reseller_id' => $reseller->id, 'customer_name' => 'Shared Name']);
        $this->customer(['customer_name' => 'Shared Name']);

        $found = CustomersInfo::where('reseller_id', $reseller->id)->search('Shared')->pluck('id');

        $this->assertSame([$own->id], $found->all());
    }

    public function test_customer_text_is_escaped_in_every_table(): void
    {
        $reseller = $this->reseller('payment-collection-report');
        $customer = $this->customer([
            'reseller_id' => $reseller->id, 'customer_name' => self::XSS, 'contact_person' => self::XSS, 'mobile' => self::XSS,
            'photo_url' => '"><script>alert(1)</script>',
        ]);
        $customer->pppUser->update(['username' => self::XSS]);
        CollectionSummary::create(['customer_collection_unique_id' => $customer->customer_unique_id, 'collection_date' => now(), 'collection_amount' => 10, 'collected_by' => self::XSS, 'payment_status' => 'paid']);

        $responses = [
            $this->actingAs($this->staff('all-customer'))->get(route('customers.data', ['filter' => 'all'])),
            $this->actingAs($reseller->user)->get(route('reseller.customers.data', ['filter' => 'all'])),
            $this->actingAs($this->staff('payment-collection-report'))->get(route('collection-report.index'), ['X-Requested-With' => 'XMLHttpRequest']),
        ];

        foreach ($responses as $response) {
            $this->assertCount(1, $response->assertOk()->json('data'));
            $cells = json_encode($response->json('data'), JSON_UNESCAPED_SLASHES);
            $this->assertStringNotContainsString('<img src=x', $cells);
            $this->assertStringNotContainsString('<script>', $cells);
            $this->assertStringContainsString('&lt;img src=x', $cells);
        }
    }

    public function test_a_reseller_report_lists_only_their_own_collections(): void
    {
        $reseller = $this->reseller('payment-collection-report');
        foreach ([$this->customer(['reseller_id' => $reseller->id]), $this->customer()] as $customer) {
            CollectionSummary::create(['customer_collection_unique_id' => $customer->customer_unique_id, 'collection_date' => now(), 'collection_amount' => 10, 'collected_by' => 'x', 'payment_status' => 'paid']);
        }
        $rows = fn (User $user) => $this->actingAs($user)->get(route('collection-report.index'), ['X-Requested-With' => 'XMLHttpRequest'])->json('data');

        $this->assertCount(1, $rows($reseller->user));
        $this->assertCount(2, $rows($this->staff('payment-collection-report')));
    }

    public function test_enabling_needs_permission_and_the_router(): void
    {
        $customer = $this->customer(['status' => 'disable']);
        $customer->pppUser->update(['status' => 'disable']);
        $id = encrypt($customer->customer_unique_id);

        $this->fakeRouter();
        $this->actingAs($this->staff('all-customer'));
        Livewire::test(CustomerList::class)->call('enableCustomer', $id);
        $this->assertSame('disable', $customer->fresh()->status);

        $this->actingAs($this->staff('all-customer', 'enable-pending-customer'));
        $this->fakeRouter(reachable: false);
        Livewire::test(CustomerList::class)->call('enableCustomer', $id);
        $this->assertSame('disable', $customer->fresh()->status);
        $this->assertSame('disable', $customer->fresh()->pppUser->status);
        $this->assertFalse((new CustomersController)->customerEnable($id)->getData()->success);
        $this->assertSame('disable', $customer->fresh()->status);

        $this->fakeRouter();
        Livewire::test(CustomerList::class)->call('enableCustomer', $id);
        $this->assertSame('active', $customer->fresh()->status);
        $this->assertSame('active', $customer->fresh()->pppUser->status);
    }

    public function test_a_static_customer_is_enabled_through_their_queue(): void
    {
        $customer = $this->customer(['status' => 'disable']);
        $customer->pppUser->update(['service' => 'static']);
        $router = $this->fakeRouter();
        $router->shouldNotReceive('enablePPPSecret');
        $router->shouldReceive('singleWrite')->once()->with('lab', '/queue simple enable [find name="user1"]')->andReturn('OK');

        $this->actingAs($this->staff('all-customer', 'enable-pending-customer'));
        Livewire::test(CustomerList::class)->call('enableCustomer', encrypt($customer->customer_unique_id));

        $this->assertSame('active', $customer->fresh()->status);
    }

    public function test_deleting_needs_permission_and_the_router(): void
    {
        $customer = $this->customer();
        $id = encrypt($customer->customer_unique_id);

        $this->fakeRouter();
        $this->actingAs($this->staff('all-customer'));
        Livewire::test(CustomerList::class)->call('deleteCustomer', $id);
        $this->assertNotSoftDeleted($customer);

        $this->actingAs($this->staff('all-customer', 'delete-customer'));
        $this->fakeRouter(reachable: false);
        Livewire::test(CustomerList::class)->call('deleteCustomer', $id);
        $this->assertNotSoftDeleted($customer);
        $this->assertNotNull(PPPSecrets::find($customer->ppp_user_id));

        $this->fakeRouter();
        Livewire::test(CustomerList::class)->call('deleteCustomer', $id);
        $this->assertSoftDeleted($customer);
        $this->assertNull(PPPSecrets::find($customer->ppp_user_id));
    }

    public function test_a_reseller_deletes_only_with_permission_and_only_their_own(): void
    {
        $this->fakeRouter();
        $reseller = $this->reseller();
        $own = $this->customer(['reseller_id' => $reseller->id]);
        $other = $this->customer();
        $this->actingAs($reseller->user);

        Livewire::test(ResellerCustomerList::class)->call('deleteCustomer', encrypt($own->customer_unique_id));
        $this->assertNotSoftDeleted($own);

        $reseller->user->givePermissionTo(Permission::findOrCreate('delete-customer', 'web'));
        Livewire::test(ResellerCustomerList::class)
            ->call('deleteCustomer', encrypt($other->customer_unique_id))
            ->call('deleteCustomer', encrypt($own->customer_unique_id));
        $this->assertNotSoftDeleted($other);
        $this->assertSoftDeleted($own);

        $reseller->update(['status' => 'suspended']);
        $this->actingAs($reseller->user->fresh());
        Livewire::test(ResellerCustomerList::class)->assertForbidden();
    }

    public function test_pushed_values_are_quoted(): void
    {
        $customer = $this->customer();
        $customer->pppUser->update(['comment' => 'x" ; /system reboot ; "$(1)', 'password' => 'a"b']);
        $router = $this->fakeRouter();
        $router->shouldReceive('singleRead')->andReturn([]);
        $sent = [];
        $router->shouldReceive('singleWrite')->andReturnUsing(function ($name, $command) use (&$sent) {
            $sent[] = $command;

            return 'OK';
        });

        $this->actingAs($this->staff('all-customer', 'edit-customer'));
        Livewire::test(CustomerList::class)->call('pushCustomer', encrypt($customer->customer_unique_id));

        $this->assertStringContainsString('comment="x\\" ; /system reboot ; \\"\\$(1)"', $sent[0]);
        $this->assertStringContainsString('password="a\\"b"', $sent[0]);
    }

    public function test_bill_totals_are_not_taken_from_the_browser(): void
    {
        $customer = $this->customer(billing: ['monthly_rent' => 500, 'total_amount' => 500, 'paid_amount' => 100, 'due_amount' => 400]);
        $id = encrypt($customer->customer_unique_id);

        $this->actingAs($this->staff('all-customer'));
        Livewire::test(CustomerList::class)->call('openBillModal', $id)->assertSet('editingBillId', null);

        $this->actingAs($this->staff('all-customer', 'update-bill'));
        Livewire::test(CustomerList::class)
            ->call('openBillModal', $id)
            ->set('additional_charge', 50)
            ->set('bill_paid_amount', 9999)
            ->set('total_amount', 1)
            ->set('bill_due_amount', 0)
            ->call('updateBill');

        $bill = $customer->fresh()->billing;
        $this->assertEquals([550, 450, 100], [$bill->total_amount, $bill->due_amount, $bill->paid_amount]);

        Livewire::test(CustomerList::class)->call('openBillModal', $id)->set('discount', -100)->call('updateBill')->assertHasErrors('discount');
    }
}
