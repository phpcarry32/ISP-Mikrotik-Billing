<?php

namespace Tests\Feature;

use App\Filament\Pages\SupportTickets;
use App\Livewire\Admin\ExpenseManager;
use App\Livewire\Admin\InventoryManager;
use App\Livewire\CustomerProfile;
use App\Livewire\EditCustomer;
use App\Livewire\Mikrotik\HotspotManager;
use App\Livewire\Mikrotik\RouterLogViewer;
use App\Livewire\Payment\Invoice;
use App\Models\CollectionSummary;
use App\Models\CustomerEquipment;
use App\Models\InventoryItem;
use App\Models\IspExpense;
use App\Models\MainSiteData;
use App\Models\PackageList;
use App\Models\PaymentSummary;
use App\Models\Reseller;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class BrokenFeatureRegressionTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private function staff(string ...$permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        return $user;
    }

    private function router(bool $reachable = true): \Mockery\MockInterface
    {
        $router = $this->fakeRouter($reachable);
        $router->shouldReceive('singleRead')->andReturn([])->byDefault();

        return $router;
    }

    private function profile($customer, string $tab = 'overview')
    {
        return Livewire::test(CustomerProfile::class, ['id' => $customer->id])->call('setTab', $tab);
    }

    private function assertToast(string $type, string $text, $page): void
    {
        $sent = collect($page->effects['dispatches'] ?? []);
        $this->assertEmpty($sent->whereIn('name', ['alert', 'notify']));
        $toasts = json_encode($sent->where('name', 'flasher:render')->values());
        $this->assertStringContainsString('"type":"'.$type.'"', $toasts);
        $this->assertStringContainsString($text, $toasts);
    }

    // E06, E07: messages reach the user

    public function test_profile_and_inventory_messages_are_shown_as_toasts(): void
    {
        $this->router();
        $this->staff('view-customer', 'edit-customer', 'manage-inventory');
        $equipment = CustomerEquipment::create(['customer_id' => ($customer = $this->customer())->id, 'device_name' => 'ONU', 'status' => 'active']);

        $this->assertToast('warning', 'marked as damaged', $this->profile($customer)->call('markEquipmentDamaged', $equipment->id));

        $item = InventoryItem::create(['name' => 'Cable <b>', 'stock_quantity' => 1]);
        $this->assertToast('success', 'Stock adjusted for Cable &lt;b', Livewire::test(InventoryManager::class)
            ->call('openStockModal', $item->id)->call('updateStock')->assertHasNoErrors());
        $this->assertSame(2, (int) $item->fresh()->stock_quantity);
    }

    public function test_clearing_router_logs_and_tickets_confirm_to_the_user(): void
    {
        $this->router()->shouldReceive('pruneOldLogs')->once();
        MainSiteData::setValue('log_retention_days', '30');
        $this->staff('mikrotik-setup');
        $this->assertToast('success', 'Logs older than 30 days cleared', Livewire::test(RouterLogViewer::class)->call('clearOldLogs'));

        $customer = $this->customer();
        $this->actingAs($customer->pppUser, 'ppp');
        Livewire::test(SupportTickets::class)
            ->set('subject', 'No internet')->set('description', 'Nothing works since today')->call('submit')->assertHasNoErrors();
        Notification::assertNotified('Your support ticket has been submitted successfully!');
        Livewire::test(SupportTickets::class)->call('closeTicket', SupportTicket::sole()->id);
        Notification::assertNotified('Support ticket has been closed successfully.');
    }

    // E08 - E11: the profile shows recorded data only

    public function test_traffic_shows_the_router_rate_or_not_available(): void
    {
        $this->staff('view-customer');
        $customer = $this->customer();
        $session = [['.id' => '*1', 'service' => 'pppoe', 'address' => '10.1.1.1']];

        $router = $this->router();
        $router->shouldReceive('singleRead')->andReturn($session);
        $router->shouldReceive('getLiveTraffic')->once()->with('lab', '<pppoe-user1>')
            ->andReturn(['name' => '<pppoe-user1>', 'tx-bits-per-second' => 8_500_000, 'rx-bits-per-second' => 1_250_000]);
        $this->profile($customer, 'traffic')
            ->assertSet('liveSession.download', '8.50')->assertSet('liveSession.upload', '1.25')
            ->assertSee('8.50')->assertDontSee('Not available');

        $router = $this->router();
        $router->shouldReceive('singleRead')->andReturn($session);
        $router->shouldReceive('getLiveTraffic')->once()->andReturn(['tx-bits-per-second' => 0, 'rx-bits-per-second' => 0]);
        $this->profile($customer, 'traffic')->assertSee('Not available')->assertDontSee('Mbps');

        $this->router();
        $this->profile($customer, 'traffic')->assertSee('Not available')->assertSee('currently offline')->assertDontSee('Mbps');
    }

    public function test_the_chart_uses_the_recorded_months(): void
    {
        $this->travelTo('2026-03-31 10:00:00');
        $this->router();
        $this->staff('view-customer');
        $customer = $this->customer();
        foreach (['2026-02-01' => 500, '2026-03-01' => 700, '2025-09-01' => 999] as $month => $rent) {
            PaymentSummary::create(['customer_payment_unique_id' => $customer->customer_unique_id, 'summary_date' => $month,
                'monthly_rent' => $rent, 'additional_charge' => 50, 'vat' => 10, 'discount' => 20, 'previous_due' => 300, 'advance' => 5]);
        }
        foreach (['2026-01-31 23:00:00' => 100, '2026-03-02 09:00:00' => 200, '2026-03-31 09:00:00' => 300] as $date => $amount) {
            CollectionSummary::create(['customer_collection_unique_id' => $customer->customer_unique_id, 'collection_date' => $date, 'collection_amount' => $amount]);
        }

        $this->profile($customer, 'billing')->assertDispatched('tabChanged')->assertViewHas('chartData', [
            'categories' => ['Oct 2025', 'Nov 2025', 'Dec 2025', 'Jan 2026', 'Feb 2026', 'Mar 2026'],
            'billed' => [0, 0, 0, 0, 540.0, 740.0],
            'collected' => [0, 0, 0, 100.0, 0, 500.0],
        ]);
    }

    public function test_the_profile_makes_no_invented_claims(): void
    {
        $this->router();
        $this->staff('view-customer', 'edit-customer');
        $package = PackageList::create(['package' => 'P20', 'plan_label' => 'Junior Plan', 'speed' => '20 Mbps', 'price' => 500]);
        $customer = $this->customer(['package_id' => $package->id]);

        $this->profile($customer)->assertSee('Junior Plan')->assertSee('20 Mbps');
        $this->profile($customer, 'activity')->assertDontSee('Verified on file')->assertDontSee('Stored encrypted')->assertSee('not stored in this system');
        $this->profile($customer, 'notifications')->assertDontSee('Test Messages Suppressed');
        $this->profile($customer, 'equipment')->assertDontSee('Active Warranty')->assertDontSee('Default Zone')->assertSee('Not recorded');
        CustomerEquipment::create(['customer_id' => $customer->id, 'device_name' => 'ONU', 'status' => 'active', 'ownership_type' => 'customer_owned', 'warranty_expiry_date' => '2030-05-06']);
        $this->profile($customer, 'equipment')->assertSee('06 May, 2030')->assertDontSee('Not recorded');

        foreach (['mikrotik', 'optical', 'diagnostics', 'tickets', 'billing'] as $tab) {
            $this->profile($customer, $tab)->assertOk();
        }
    }

    // E05, E04, E12 - E15, E19

    public function test_stock_tracking_is_hidden_without_its_plugin(): void
    {
        $this->staff('manage-expenses');
        $expense = IspExpense::create(['category' => 'item_purchase', 'title' => 'ONU box', 'amount' => 100, 'expense_date' => now()]);

        $page = Livewire::test(ExpenseManager::class)->assertSee('ONU box')->assertDontSee('Track in Inventory');
        $this->assertToast('error', 'plugin is not installed', $page->call('openTrackInventory', $expense->id)->assertSet('showTrackModal', false));
        $page->call('submitTrackInventory')->assertOk();
        $page->call('viewExpenseInventory', $expense->id)->assertSee(route('admin.inventory'))->assertDontSee('Track in Inventory');
    }

    public function test_the_invoice_shows_the_month_of_the_latest_bill(): void
    {
        $this->travelTo('2026-03-31 23:50:00');
        $this->staff('payment-collection-invoice');
        $customer = $this->customer();
        $open = fn () => Livewire::test(Invoice::class)->call('selectCustomer', encrypt($customer->customer_unique_id));

        $open()->assertSee('Mar 2026');
        // At the end of March the bill of April is already open.
        PaymentSummary::create(['customer_payment_unique_id' => $customer->customer_unique_id, 'summary_date' => '2026-04-01', 'monthly_rent' => 1000]);
        $open()->assertSee('Apr 2026')->assertDontSee('Mar 2026');
        $this->travelTo('2026-06-10');
        $open()->assertSee('Apr 2026')->assertDontSee('Jun 2026');
    }

    public function test_the_reseller_badge_shows_company_or_name(): void
    {
        foreach (['Net Partner' => 'Net Partner', '' => 'Rahim Uddin'] as $company => $shown) {
            $owner = User::factory()->create(['name' => 'Rahim Uddin']);
            $reseller = Reseller::create(['user_id' => $owner->id, 'company' => $company ?: null, 'commission_percentage' => 10, 'balance' => 0, 'status' => 'active']);
            $customer = $this->customer(['reseller_id' => $reseller->id]);
            $this->staff('all-customer');

            $row = collect($this->getJson(route('customers.data', ['filter' => 'reseller', 'reseller_id' => $reseller->id]))->assertOk()->json('data'))->sole();
            $this->assertStringContainsString($shown.'</span>', $row['customer_identity']);
        }
    }

    public function test_choosing_a_hotspot_package_keeps_the_time_limit(): void
    {
        $component = new HotspotManager;
        $component->hotspotPackages = [PackageList::create(['package' => 'H1', 'price' => 20])];
        $component->v_limit_uptime = '3h';
        $component->v_profile = 'H1';
        $component->updatedVProfile();

        $this->assertSame([20.0, '3h'], [$component->v_price, $component->v_limit_uptime]);
    }

    public function test_checked_permissions_can_be_assigned_and_are_given_to_nobody(): void
    {
        $roles = Role::count();
        $this->seed(PermissionSeeder::class);

        foreach (['address-setup-create', 'address-setup-edit', 'address-setup-delete', 'package-setup-create', 'package-setup-edit',
            'package-setup-delete', 'create-reseller', 'manage-tickets', 'view-tickets', 'view-user-role', 'push-customers'] as $name) {
            $this->assertCount(0, Permission::findByName($name, 'web')->roles, $name);
        }
        $this->assertSame($roles, Role::count());
    }

    public function test_the_collection_report_has_only_its_list_page(): void
    {
        $this->assertTrue(Route::has('collection-report.index'));
        foreach (['create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
            $this->assertFalse(Route::has("collection-report.{$action}"));
        }
        $this->staff('payment-collection-report');
        $this->get(route('collection-report.index'))->assertOk();
    }

    // Extra items

    public function test_equipment_without_stock_cannot_be_assigned(): void
    {
        $this->router();
        $this->staff('view-customer', 'edit-customer');
        $customer = $this->customer();
        $item = InventoryItem::create(['name' => 'ONU', 'stock_quantity' => 1]);
        $assign = fn () => $this->profile($customer)->call('openAssignEquipmentModal')->set('selectedInventoryItemId', $item->id)->call('saveAssignEquipment');

        $assign()->assertHasNoErrors();
        $assign()->assertHasErrors('selectedInventoryItemId');
        $this->assertSame([0, 1], [(int) $item->fresh()->stock_quantity, CustomerEquipment::count()]);

        // Equipment that is not from stock can still be recorded.
        $this->profile($customer)->call('openAssignEquipmentModal')->set('equipmentDeviceName', 'Own router')->call('saveAssignEquipment')->assertHasNoErrors();
        $this->assertSame(2, CustomerEquipment::count());
    }

    public function test_free_reconnects_a_suspended_customer(): void
    {
        $this->staff('edit-customer');
        $setFree = fn ($customer) => Livewire::test(EditCustomer::class, ['customerId' => encrypt($customer->customer_unique_id)])
            ->call('updateCustomer', 'official.status', 'free');
        $suspended = $this->customer(['status' => 'disable']);
        $suspended->pppUser->update(['status' => 'disable']);

        $this->router()->shouldReceive('enablePPPSecret')->once()->andThrow(new \Exception('router unreachable'));
        $setFree($suspended);
        $this->assertSame(['disable', 'disable'], [$suspended->fresh()->status, $suspended->fresh()->pppUser->status]);

        $this->router()->shouldReceive('enablePPPSecret')->once()->with($suspended->customer_unique_id, 'lab', 'user1');
        $setFree($suspended);
        $this->assertSame(['free', 'active'], [$suspended->fresh()->status, $suspended->fresh()->pppUser->status]);

        // Someone who is connected already keeps their session.
        $active = $this->customer();
        $this->router()->shouldNotReceive('enablePPPSecret');
        $setFree($active);
        $this->assertSame('free', $active->fresh()->status);
    }
}
