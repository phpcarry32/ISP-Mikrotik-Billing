<?php

namespace Tests\Feature\Network;

use App\Http\Controllers\MikrotikController;
use App\Livewire\MikrotikSync;
use App\Models\CustomersInfo;
use App\Models\PPPSecrets;
use App\Models\RouterList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class MikrotikSyncTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private function sync(mixed $data, bool $status = true): void
    {
        RouterList::firstOrCreate(['router_name' => 'lab'], ['ip_address' => '192.0.2.1', 'username' => 'x', 'password' => 'x', 'ssh_port' => 22, 'action' => 'connected']);
        $router = \Mockery::mock(MikrotikController::class)->makePartial();
        $router->shouldReceive('routerList')->andReturn(['lab' => ['status' => $status, 'type' => 'API', 'data' => $data]]);
        $this->app->instance(MikrotikController::class, $router);

        app(MikrotikSync::class)->allSync();
    }

    private function secret(string $name, array $extra = []): array
    {
        return $extra + ['.id' => '*1', 'name' => $name, 'password' => 'secret', 'service' => 'pppoe', 'profile' => '10M', 'disabled' => 'false'];
    }

    private function assertState(CustomersInfo $customer, string $customerStatus, string $secretStatus): void
    {
        $this->assertSame([$customerStatus, $secretStatus], [$customer->fresh()->status, $customer->pppUser->fresh()->status]);
    }

    public function test_a_suspended_customer_on_the_expired_profile_stays_suspended(): void
    {
        foreach (['disable', 'inactive'] as $status) {
            $customer = $this->customer(['status' => $status]);
            $customer->pppUser->update(['status' => 'disable']);

            $this->sync([$this->secret('user1', ['profile' => 'Expired']), $this->secret('user2', ['profile' => 'Expired'])]);

            $this->assertState($customer, $status, 'disable');
            $this->assertSame('10M', $customer->pppUser->fresh()->profile);
        }
    }

    public function test_a_suspended_customer_still_open_on_the_router_is_not_reactivated(): void
    {
        $customer = $this->customer(['status' => 'disable']);

        $this->sync([$this->secret('user1')]);

        $this->assertState($customer, 'disable', 'disable');
    }

    public function test_a_customer_disabled_on_the_router_is_disabled_in_billing(): void
    {
        $customer = $this->customer();
        $inactive = $this->customer(['status' => 'inactive']);

        $this->sync([$this->secret('user1', ['disabled' => 'true']), $this->secret('user2', ['disabled' => 'true'])]);

        $this->assertState($customer, 'disable', 'disable');
        $this->assertState($inactive, 'inactive', 'disable');
    }

    public function test_a_paid_customer_waiting_for_the_router_keeps_the_active_status(): void
    {
        $customer = $this->customer();
        $customer->pppUser->update(['status' => 'disable']);

        $this->sync([$this->secret('user1', ['disabled' => 'true'])]);
        $this->assertState($customer, 'active', 'disable');

        $this->sync([$this->secret('user1')]);
        $this->assertState($customer, 'active', 'active');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unusableReads')]
    public function test_an_unusable_read_changes_nothing(mixed $data, bool $status = true): void
    {
        $customer = $this->customer();

        $this->sync($data, $status);

        $this->assertState($customer, 'active', 'active');
        $this->assertSame(1, PPPSecrets::count());
    }

    public static function unusableReads(): array
    {
        return [
            'empty list' => [[]],
            'text' => ['bad command name'],
            'missing' => [null],
            'text rows' => [['some banner text']],
            'row without name' => [[['name' => 'user1'], ['password' => 'x']]],
            'failed' => [[], false],
        ];
    }

    public function test_only_missing_secrets_are_marked_removed(): void
    {
        $here = $this->customer();
        $gone = $this->customer();
        $static = $this->customer();
        $static->pppUser->update(['service' => 'static']);

        $this->sync([$this->secret('user1')]);

        $this->assertState($here, 'active', 'active');
        $this->assertState($gone, 'active', 'removed');
        $this->assertState($static, 'active', 'active');
    }

    public function test_new_customer_ids_skip_deleted_customers(): void
    {
        foreach (['FCNET100', 'FCNET101'] as $id) {
            CustomersInfo::create(['customer_unique_id' => $id, 'customer_name' => $id, 'connection_date' => now(), 'status' => 'inactive']);
        }
        CustomersInfo::where('customer_unique_id', 'FCNET101')->first()->delete();

        $this->sync([$this->secret('new1'), $this->secret('new2')]);

        $this->assertSame(['FCNET102', 'FCNET103'], CustomersInfo::where('status', 'pending')->orderBy('id')->pluck('customer_unique_id')->all());
    }

    public function test_the_router_page_requires_permission_on_every_request_and_hides_the_password(): void
    {
        $router = RouterList::create(['router_name' => 'lab', 'ip_address' => '192.0.2.1', 'username' => 'x', 'password' => 'TopSecret9', 'ssh_port' => 22, 'action' => 'disconnected']);
        $user = User::factory()->create();
        Permission::create(['name' => 'mikrotik-setup']);
        $user->givePermissionTo('mikrotik-setup');
        $this->actingAs($user);

        $page = Livewire::test(MikrotikSync::class)->assertOk()->call('edit', $router->id)->assertSet('password', '');
        $this->assertStringNotContainsString('TopSecret9', $page->html().json_encode($page->snapshot));

        $user->revokePermissionTo('mikrotik-setup');
        $this->actingAs($user->fresh());
        $page->call('delete', $router->id)->assertForbidden();
        $this->assertNotNull($router->fresh());
    }

    public function test_the_browser_cannot_feed_made_up_secrets(): void
    {
        $this->assertFalse((new \ReflectionMethod(MikrotikSync::class, 'userSync'))->isPublic());
    }
}
