<?php

namespace Tests\Feature\Security;

use App\Livewire\CustomerProfile;
use App\Models\CustomerEquipment;
use App\Models\InventoryItem;
use App\Models\LogTable;
use App\Models\NotificationLogs;
use App\Models\PackageList;
use App\Models\Reseller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class CustomerProfileSecurityTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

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

    private function profile($customer)
    {
        return Livewire::test(CustomerProfile::class, ['id' => $customer->id]);
    }

    public function test_the_profile_needs_permission_and_ownership(): void
    {
        $this->router();
        $reseller = $this->reseller('view-customer');
        $own = $this->customer(['reseller_id' => $reseller->id]);
        $other = $this->customer();

        $this->actingAs($this->staff('view-user'));
        $this->get(route('customers.show', $own->id))->assertForbidden();

        $this->actingAs($reseller->user);
        $this->get(route('customers.show', $other->id))->assertNotFound();
        $this->get(route('customers.show', encrypt($other->customer_unique_id)))->assertNotFound();
        $this->get(route('customers.show', encrypt($own->customer_unique_id)))->assertOk()->assertSee($own->customer_name);

        // The network pages link with the primary key.
        $this->actingAs($this->staff('view-customer'))->get(route('customers.show', $other->id))->assertOk();
    }

    public function test_actions_need_their_own_permission(): void
    {
        $customer = $this->customer();
        $this->router();
        $equipment = CustomerEquipment::create(['customer_id' => $customer->id, 'device_name' => 'ONU', 'status' => 'active']);
        $this->actingAs($this->staff('view-customer'));

        foreach ([['submitPayment'], ['submitPackageChange'], ['disconnectSession'], ['toggleSecret'], ['saveAssignEquipment'], ['returnEquipment', $equipment->id], ['markEquipmentDamaged', $equipment->id]] as $call) {
            $this->profile($customer)->call(...$call)->assertForbidden();
        }
        $this->assertSame('active', $equipment->fresh()->status);
    }

    public function test_the_ppp_password_is_for_editing_staff_only(): void
    {
        $this->router();
        $reseller = $this->reseller('view-customer', 'edit-customer');
        $customer = $this->customer(['reseller_id' => $reseller->id]);
        $customer->pppUser->update(['password' => 'ppp-Pa55']);

        $this->actingAs($reseller->user);
        $this->profile($customer)->assertDontSee('ppp-Pa55')->call('toggleSecret')->assertForbidden();

        $this->actingAs($this->staff('edit-customer'));
        $this->profile($customer)->assertDontSee('ppp-Pa55')->call('toggleSecret')->assertSee('ppp-Pa55');
    }

    public function test_a_package_change_follows_the_router(): void
    {
        $customer = $this->customer()->fresh();
        $package = PackageList::create(['package' => '20M', 'plan_label' => 'Twenty', 'price' => 1500, 'router_name' => 'lab']);
        $this->actingAs($this->staff('edit-customer'));
        $change = fn () => $this->profile($customer)->set('selectedPackageId', $package->id)->call('submitPackageChange');

        $this->router(reachable: false);
        $change();
        $fresh = $customer->fresh();
        $this->assertEquals($customer->package_id, $fresh->package_id);
        $this->assertSame($customer->pppUser->profile, $fresh->pppUser->profile);
        $this->assertEquals($customer->billing->monthly_rent, $fresh->billing->monthly_rent);

        $this->router();
        $change()->assertSet('showPackageModal', false);
        $fresh = $customer->fresh();
        $this->assertEquals([$package->id, '20M'], [$fresh->package_id, $fresh->pppUser->profile]);
        $this->assertEquals(1500, $fresh->billing->monthly_rent);

        // MySQL rejects anything else: record_id is numeric and the data columns are JSON.
        $log = LogTable::sole();
        $this->assertEquals($customer->id, $log->record_id);
        $this->assertJson($log->getRawOriginal('old_data'));
        $this->assertJson($log->getRawOriginal('new_data'));
    }

    public function test_a_reseller_can_only_sell_their_own_packages(): void
    {
        $reseller = $this->reseller('edit-customer');
        $customer = $this->customer(['reseller_id' => $reseller->id]);
        $foreign = PackageList::create(['package' => 'Cheap', 'price' => 1]);
        $own = PackageList::create(['package' => 'Mine', 'price' => 700, 'reseller_id' => $reseller->id]);
        $this->router();
        $this->actingAs($reseller->user);
        $change = fn ($id) => $this->profile($customer)->set('selectedPackageId', $id)->call('submitPackageChange');

        $change($foreign->id);
        $this->assertNotEquals($foreign->id, $customer->fresh()->package_id);
        $change($own->id)->assertOk();
        $this->assertEquals($own->id, $customer->fresh()->package_id);
    }

    public function test_equipment_is_returned_once_and_only_for_this_customer(): void
    {
        $this->router();
        $item = InventoryItem::create(['name' => 'ONU', 'stock_quantity' => 5]);
        [$customer, $other] = [$this->customer(), $this->customer()];
        $mine = CustomerEquipment::create(['customer_id' => $customer->id, 'inventory_item_id' => $item->id, 'device_name' => 'ONU', 'status' => 'active']);
        $theirs = CustomerEquipment::create(['customer_id' => $other->id, 'inventory_item_id' => $item->id, 'device_name' => 'ONU', 'status' => 'active']);
        $this->actingAs($this->staff('edit-customer'));

        foreach ([$theirs, $mine, $mine] as $equipment) {
            try {
                $this->profile($customer)->call('returnEquipment', $equipment->id);
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            }
        }

        $this->assertEquals(['active', 'returned', 6], [$theirs->fresh()->status, $mine->fresh()->status, $item->fresh()->stock_quantity]);
    }

    public function test_notifications_of_other_customers_are_not_shown(): void
    {
        $this->router();
        $customer = $this->customer(['customer_unique_id' => 'T100']);
        NotificationLogs::create(['title' => 'Own entry', 'message' => 'T100 (user1) was disabled', 'status' => 'sent', 'type' => 'x']);
        NotificationLogs::create(['title' => 'Foreign entry', 'message' => 'T1001 (user2) was disabled', 'status' => 'sent', 'type' => 'x']);
        $this->actingAs($this->staff('view-customer'));

        $this->profile($customer)->call('setTab', 'notifications')->assertSee('Own entry')->assertDontSee('Foreign entry');
    }

    public function test_a_suspended_customer_is_not_reconnected_by_a_package_change(): void
    {
        $customer = $this->customer(['status' => 'disable']);
        $package = PackageList::create(['package' => '20M', 'price' => 1500, 'router_name' => 'lab']);
        $this->router()->shouldNotReceive('singleWrite', 'enablePPPSecret');
        $this->actingAs($this->staff('edit-customer'));

        $this->profile($customer)->set('selectedPackageId', $package->id)->call('submitPackageChange');

        $this->assertSame(['disable', '20M'], [$customer->fresh()->status, $customer->fresh()->pppUser->profile]);
    }

    public function test_disconnecting_reports_what_the_router_did(): void
    {
        $customer = $this->customer();
        $this->actingAs($this->staff('edit-customer'));

        foreach (['success' => true, 'error' => false] as $type => $ok) {
            $this->router()->shouldReceive('kickPppActiveSession')->once()->with('lab', 'user1')->andReturn(['status' => $ok, 'message' => 'router answer']);
            $page = $this->profile($customer)->call('disconnectSession');
            $this->assertStringContainsString('"type":"'.$type.'"', json_encode(collect($page->effects['dispatches'])->where('name', 'flasher:render')->values()));
        }
    }
}
