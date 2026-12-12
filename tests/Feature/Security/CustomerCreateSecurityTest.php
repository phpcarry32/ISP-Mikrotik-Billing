<?php

namespace Tests\Feature\Security;

use App\Filament\Pages\Auth\Register;
use App\Filament\Pages\ChangePassword;
use App\Livewire\NewCustomer;
use App\Models\CustomersInfo;
use App\Models\PackageList;
use App\Models\PPPSecrets;
use App\Models\Reseller;
use App\Models\RouterList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class CustomerCreateSecurityTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private const PPP = ['router_name' => 'lab', 'service' => 'pppoe', 'profile' => '10M', 'username' => 'fresh', 'password' => 'pass'];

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

    private function router(bool $reachable = true): \Mockery\MockInterface
    {
        $router = $this->fakeRouter($reachable);
        $router->shouldReceive('singleRead')->andReturn([]);

        return $router;
    }

    private function form(array $values = [])
    {
        PackageList::firstOrCreate(['package' => '10M', 'router_name' => $values['router_name'] ?? null], ['price' => 500]);
        $page = Livewire::test(NewCustomer::class);
        foreach ($values + ['customer_name' => 'New Person', 'mobile' => '01711111111', 'package_name' => '10M', 'monthly_rent' => 500] as $key => $value) {
            $page->set($key, $value);
        }

        return $page;
    }

    public function test_the_next_id_skips_deleted_and_existing_customers(): void
    {
        $this->router();
        $this->customer(['customer_unique_id' => 'FCNET108']);
        $this->customer(['customer_unique_id' => 'FCNET107', 'ppp_user_id' => null])->delete();
        $this->actingAs($this->staff('create-customer'));

        $this->form()->call('save')->assertHasNoErrors();

        $this->assertSame('FCNET109', CustomersInfo::where('customer_name', 'New Person')->sole()->customer_unique_id);
    }

    public function test_a_lost_race_for_an_id_takes_the_next_one(): void
    {
        $this->customer(['customer_unique_id' => 'TAKEN1']);
        $attempts = 0;
        $customer = CustomersInfo::createWithNextId(function (string $id) use (&$attempts) {
            return CustomersInfo::create(['customer_unique_id' => ++$attempts === 1 ? 'TAKEN1' : $id, 'customer_name' => 'Second']);
        });

        $this->assertSame([2, 'Second'], [$attempts, $customer->customer_name]);
    }

    public function test_network_details_need_permission_to_create_router_users(): void
    {
        $this->customer();
        $this->router();

        $this->actingAs($this->staff('view-customer'));
        Livewire::test(NewCustomer::class)->assertForbidden();
        $this->actingAs($this->staff('create-customer'));
        $this->form(self::PPP)->call('save')->assertForbidden();
        $this->actingAs($this->reseller('create-customer')->user);
        $this->form(self::PPP)->call('save')->assertForbidden();

        $this->assertFalse(CustomersInfo::where('customer_name', 'New Person')->exists());
    }

    public function test_the_new_secret_is_quoted_and_created_disabled(): void
    {
        $this->customer();
        $sent = [];
        $router = $this->router();
        $router->shouldReceive('singleWrite')->andReturnUsing(function ($name, $command) use (&$sent) {
            $sent[] = $command;

            return 'OK';
        });
        $this->actingAs($this->staff('create-customer', 'mikrotik-user-create'));

        $this->form(['password' => 'a" disabled=no', 'comment' => '$(x)'] + self::PPP)->call('save')->assertHasNoErrors();

        $this->assertCount(1, $sent);
        $this->assertStringContainsString('password="a\" disabled=no"', $sent[0]);
        $this->assertStringContainsString('comment="\$(x)"', $sent[0]);
        $this->assertStringEndsWith('disabled=yes', $sent[0]);
        $customer = CustomersInfo::where('customer_name', 'New Person')->sole();
        $this->assertSame(['pending', 'fresh'], [$customer->status, $customer->pppUser->username]);
    }

    public function test_phone_numbers_are_stored_with_one_country_code(): void
    {
        $this->customer();
        $this->actingAs($this->staff('create-customer'));

        // The browser sends 880…; a typed local number must end up the same.
        foreach (['8801712345678', '01712345678'] as $typed) {
            $this->form(['mobile' => $typed])->call('save')->assertHasNoErrors();
            $customer = CustomersInfo::where('customer_name', 'New Person')->latest('id')->first();
            $this->assertSame(['8801712345678', null], [$customer->mobile, $customer->alternative_mobile]);
            $customer->forceDelete();
        }
    }

    public function test_a_router_failure_creates_no_customer(): void
    {
        $this->customer();
        $this->router()->shouldReceive('singleWrite')->once()->andThrow(new \Exception('router unreachable'));
        $this->actingAs($this->staff('create-customer', 'mikrotik-user-create'));

        $this->form(self::PPP)->call('save')->assertNoRedirect();

        $this->assertFalse(CustomersInfo::where('customer_name', 'New Person')->exists());
        $this->assertFalse(PPPSecrets::where('username', 'fresh')->exists());
    }

    public function test_the_ppp_user_is_looked_up_on_the_chosen_router(): void
    {
        $taken = $this->customer();
        $username = $taken->pppUser->username;
        RouterList::create(['router_name' => 'second', 'ip_address' => '192.0.2.2', 'username' => 'x', 'password' => 'x', 'action' => 'connected']);
        $this->router();
        $this->actingAs($this->staff('create-customer', 'mikrotik-user-create'));

        $this->form(['username' => $username] + self::PPP)->call('save');
        $this->assertFalse(CustomersInfo::where('customer_name', 'New Person')->exists());

        $this->form(['username' => $username, 'router_name' => 'second'] + self::PPP)->call('save')->assertHasNoErrors();
        $customer = CustomersInfo::where('customer_name', 'New Person')->sole();
        $this->assertSame('second', $customer->pppUser->router_name);
        $this->assertNotEquals($taken->ppp_user_id, $customer->ppp_user_id);
    }

    public function test_portal_registration_skips_a_deleted_customers_id(): void
    {
        $this->customer(['customer_unique_id' => 'FCNET200', 'ppp_user_id' => null])->delete();

        $secret = (new \ReflectionMethod(Register::class, 'handleRegistration'))
            ->invoke(new Register, ['username' => 'selfreg', 'password' => 'secret1', 'customer_name' => 'Self', 'mobile' => '01711111111']);

        $customer = CustomersInfo::where('ppp_user_id', $secret->id)->sole();
        $this->assertSame(['FCNET201', 'pending'], [$customer->customer_unique_id, $customer->status]);
    }

    public function test_the_portal_password_changes_only_when_the_router_accepts_it(): void
    {
        $secret = $this->customer()->pppUser;
        $this->actingAs($secret, 'ppp');
        $change = fn (string $new = 'newsecret') => Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'secret')->set('newPassword', $new)->set('confirmPassword', $new)->call('save');

        $this->router(reachable: false);
        $change()->assertHasErrors('newPassword');
        $this->assertSame('secret', $secret->fresh()->password);

        $this->router();
        $change("new\tsecret")->assertHasErrors('newPassword');
        $change()->assertHasNoErrors()->assertSet('success', true);
        $this->assertSame('newsecret', $secret->fresh()->password);
    }

    public function test_a_self_registered_customer_without_a_router_can_change_their_password(): void
    {
        $secret = PPPSecrets::create(['username' => 'selfreg', 'password' => 'secret', 'service' => 'pppoe']);
        $this->router();
        $this->actingAs($secret, 'ppp');

        Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'secret')->set('newPassword', 'newsecret')->set('confirmPassword', 'newsecret')->call('save')->assertHasNoErrors();

        $this->assertSame('newsecret', $secret->fresh()->password);
    }
}
