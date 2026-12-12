<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\MikrotikController;
use App\Livewire\Admin\ExpenseManager;
use App\Livewire\Admin\InventoryManager;
use App\Livewire\Admin\ManagePurchaseRequests;
use App\Livewire\NotificationList;
use App\Livewire\PackageListSetup;
use App\Models\CustomersInfo;
use App\Models\InventoryItem;
use App\Models\IspExpense;
use App\Models\NotificationLogs;
use App\Models\OltDevice;
use App\Models\PackageList;
use App\Models\PackagePurchaseRequest;
use App\Models\Reseller;
use App\Models\RouterList;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        foreach (['Super Admin', 'Admin', 'Accountant', 'Tech', 'Reseller'] as $role) {
            Role::create(['name' => $role]);
        }
        // No test here may reach a router.
        $this->app->instance(MikrotikController::class, \Mockery::mock(MikrotikController::class));
    }

    private function staff(array $permissions = [], array $roles = []): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $user->assignRole($roles);

        return $user;
    }

    private function reseller(array $permissions = [], string $status = 'active'): User
    {
        $user = $this->staff($permissions, ['Reseller']);
        Reseller::create(['user_id' => $user->id, 'company' => 'R', 'commission_percentage' => 10, 'balance' => 0, 'status' => $status]);

        return $user->fresh();
    }

    public function test_the_package_page_does_not_send_router_credentials(): void
    {
        RouterList::create(['router_name' => 'lab', 'ip_address' => '192.0.2.1', 'username' => 'router-login', 'password' => 'router-secret', 'action' => 'connected', 'ssh_port' => 22]);
        PackageList::create(['package' => 'Fast', 'price' => 500, 'router_name' => 'lab']);
        $this->actingAs($this->staff(['package-setup']));

        $page = Livewire::test(PackageListSetup::class)->assertOk()->assertSee('Fast')->assertSee('lab');

        $this->assertSame(['id', 'router_name'], array_keys($page->get('packagesData')[0]['router']));
        $this->assertStringNotContainsString('router-secret', json_encode($page->snapshot).$page->html());
    }

    public function test_router_and_olt_credentials_are_not_serialised(): void
    {
        $router = new RouterList(['router_name' => 'lab', 'username' => 'u', 'password' => 'p']);
        $olt = new OltDevice(['name' => 'olt', 'username' => 'u', 'password' => 'p', 'enable_password' => 'e', 'snmp_community' => 'c']);

        $this->assertSame(['router_name'], array_keys($router->toArray()));
        $this->assertSame(['name'], array_keys($olt->toArray()));
        $this->assertSame('p', $router->password);
    }

    public function test_packages_need_permission_per_action_and_exclude_resellers(): void
    {
        $package = PackageList::create(['package' => 'Fast', 'price' => 500]);

        $this->actingAs($this->reseller(['package-setup']));
        Livewire::test(PackageListSetup::class)->assertForbidden();

        $this->actingAs($this->staff(['package-setup']));
        Livewire::test(PackageListSetup::class)->call('editPackage', $package->id)->assertForbidden();
        Livewire::test(PackageListSetup::class)->call('deletePackage', $package->id)->assertForbidden();
        Livewire::test(PackageListSetup::class)->set('package_id', $package->id)->set('package_name', 'Hacked')->set('price', 1)
            ->call('createPackage')->assertForbidden();
        $this->assertSame('Fast', $package->fresh()->package);

        $this->actingAs($this->staff(['package-setup', 'edit-package', 'delete-package']));
        Livewire::test(PackageListSetup::class)->call('editPackage', $package->id)->set('package_name', 'Faster')
            ->call('createPackage')->assertHasNoErrors();
        $this->assertSame('Faster', $package->fresh()->package);
        Livewire::test(PackageListSetup::class)->call('deletePackage', $package->id);
        $this->assertModelMissing($package);
    }

    public function test_losing_access_stops_an_open_package_page(): void
    {
        $user = $this->staff(['package-setup']);
        $this->actingAs($user);
        $page = Livewire::test(PackageListSetup::class)->assertOk();

        $user->revokePermissionTo('package-setup');
        $page->call('saveSortOrder')->assertForbidden();
    }

    public function test_imports_need_permission_and_exclude_resellers(): void
    {
        $file = fn () => ['file' => UploadedFile::fake()->createWithContent('a.csv', "username\nnobody\n")];
        $routes = [
            'import' => ['create-customer', 'edit-customer'],
            'collection.form' => ['payment-collection'],
            'monthly.bill.form' => ['update-bill'],
        ];

        $this->actingAs($this->staff(['view-customer']))->get(route('import.form'))->assertForbidden();
        $this->actingAs($this->staff(['update-bill']))->get(route('import.form'))->assertOk();

        foreach ($routes as $route => $permissions) {
            $this->actingAs($this->staff(['view-customer']))->post(route($route), $file())->assertForbidden();
            $this->actingAs($this->reseller($permissions))->post(route($route), $file())->assertForbidden();
            $this->actingAs($this->staff($permissions))->post(route($route), $file())->assertRedirect();
        }
    }

    public function test_expense_changes_stop_without_permission(): void
    {
        // Dated outside the listed month: listing an expense needs the optional inventory plugin.
        $open = fn () => Livewire::test(ExpenseManager::class);
        $fill = fn () => $open()->set('category', 'raw_bill')->set('title', 'Bandwidth')->set('amount', '100')->set('expense_date', '2001-01-01')->call('save');

        $this->actingAs($this->staff([], ['Tech']));
        $fill();
        $open()->call('openCreate')->assertSet('showModal', false);
        $this->assertDatabaseEmpty('isp_expenses');

        $this->actingAs($this->staff([], ['Accountant']));
        $fill()->assertHasNoErrors();
        $expense = IspExpense::firstOrFail();

        // Deleting is for Super Admins only.
        $open()->call('delete', $expense->id);
        $this->assertModelExists($expense);
    }

    public function test_purchase_request_changes_stop_without_permission(): void
    {
        $request = PackagePurchaseRequest::create(['name' => 'A', 'phone' => '01888222333', 'address' => 'x', 'package_name' => 'P', 'price' => 1, 'status' => 'pending']);

        $this->actingAs($this->staff([], ['Tech']));
        Livewire::test(ManagePurchaseRequests::class)->call('changeStatus', $request->id, 'completed')->call('delete', $request->id)
            ->set('selectedRequestId', $request->id)->set('selectedRequestStatus', 'completed')->call('saveDetails');
        $this->assertSame('pending', $request->fresh()->status);

        $this->actingAs($this->staff([], ['Admin']));
        Livewire::test(ManagePurchaseRequests::class)->call('changeStatus', $request->id, 'contacted');
        $this->assertSame('contacted', $request->fresh()->status);
    }

    public function test_the_profit_summary_is_refused_without_permission(): void
    {
        // The page uses MySQL's DATE_FORMAT, which SQLite does not have.
        DB::connection()->getPdo()->sqliteCreateFunction('DATE_FORMAT', fn ($date, $format) => date('Y-m', strtotime($date)));

        $this->actingAs($this->staff([], ['Tech']))->get(route('admin.profit-summary'))->assertForbidden();
        $this->actingAs($this->staff([], ['Accountant']))->get(route('admin.profit-summary'))->assertOk();
    }

    public function test_inventory_can_be_viewed_by_staff_but_changed_only_by_managers(): void
    {
        $item = InventoryItem::create(['name' => 'ONU', 'category' => 'onu', 'unit' => 'pcs', 'stock_quantity' => 5, 'purchase_price' => 1, 'selling_price' => 1, 'alert_quantity' => 1, 'warranty_months' => 1, 'status' => 'active']);
        $adjust = fn () => Livewire::test(InventoryManager::class)->assertOk()->set('stockItemId', $item->id)
            ->set('stockAdjustment', 3)->call('updateStock');

        $this->actingAs($this->staff(['all-customer']));
        Livewire::test(InventoryManager::class)->assertForbidden();

        $this->actingAs($this->staff([], ['Tech']));
        $adjust();
        Livewire::test(InventoryManager::class)->call('deleteItem', $item->id);
        $this->assertSame(5, (int) $item->fresh()->stock_quantity);

        $this->actingAs($this->staff([], ['Admin']));
        $adjust();
        $this->assertSame(8, (int) $item->fresh()->stock_quantity);
    }

    public function test_the_dis_report_data_is_checked_and_scoped_to_the_reseller(): void
    {
        $reseller = $this->reseller(['all-customer']);
        CustomersInfo::create(['customer_unique_id' => 'A1', 'customer_name' => 'Own', 'mobile' => '01711111111', 'status' => 'active', 'connection_date' => now(), 'reseller_id' => $reseller->reseller->id]);
        CustomersInfo::create(['customer_unique_id' => 'A2', 'customer_name' => 'Other', 'mobile' => '01711111112', 'status' => 'active', 'connection_date' => now()]);
        $data = fn (User $user) => $this->actingAs($user)->get(route('dis-report-table'), ['X-Requested-With' => 'XMLHttpRequest']);

        $data($this->staff(['view-customer']))->assertForbidden();
        $this->assertSame(['Own'], $data($reseller)->assertOk()->json('data.*.customer_name'));
        $this->assertCount(2, $data($this->staff(['all-customer']))->assertOk()->json('data'));
    }

    public function test_notifications_are_for_admins(): void
    {
        NotificationLogs::insert(['title' => 'T', 'message' => 'M', 'type' => 'info', 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->reseller());
        Livewire::test(NotificationList::class)->assertOk()->assertSet('notificationCount', 0)->call('loadNotifications')->assertForbidden();
        Livewire::test(NotificationList::class)->call('markAllAsRead')->assertForbidden();
        $this->assertSame(1, NotificationLogs::whereNull('read_by')->count());

        $this->actingAs($this->staff([], ['Admin']));
        Livewire::test(NotificationList::class)->call('markAllAsRead')->assertOk();
        $this->assertSame(0, NotificationLogs::whereNull('read_by')->count());
    }

    public function test_server_monitoring_is_for_the_super_admin(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Gate::allows('viewPulse'));
        $this->actingAs($this->staff(['view-customer']));
        $this->assertFalse(\Illuminate\Support\Facades\Gate::allows('viewPulse'));
        $this->actingAs($this->staff([], ['Super Admin']));
        $this->assertTrue(\Illuminate\Support\Facades\Gate::allows('viewPulse'));
    }

    public function test_a_suspended_reseller_is_signed_out_everywhere(): void
    {
        $this->actingAs($this->reseller(['payment-collection']))->get(route('payment-collection'))->assertOk();

        foreach (['payment-collection', 'reseller.wallet.index'] as $route) {
            $this->actingAs($this->reseller(['payment-collection'], 'suspended'))->get(route($route))->assertRedirect(route('login'));
            $this->assertGuest('web');
        }
    }

    public function test_the_permission_seeder_can_run_again_without_changing_roles(): void
    {
        $role = Role::findByName('Tech')->givePermissionTo('view-customer');
        $count = Permission::count();

        $this->seed(PermissionSeeder::class);

        $this->assertSame($count, Permission::count());
        $this->assertSame(['view-customer'], $role->fresh()->permissions->pluck('name')->all());
        foreach (['edit', 'report', 'invoice'] as $name) {
            $this->assertDatabaseHas('permissions', ['name' => "payment-collection-{$name}", 'guard_name' => 'web']);
        }
    }
}
