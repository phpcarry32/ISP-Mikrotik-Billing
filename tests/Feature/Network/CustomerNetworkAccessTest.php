<?php

namespace Tests\Feature\Network;

use App\Http\Controllers\MikrotikController;
use App\Livewire\Portal\PortalTrafficMonitor;
use App\Models\Reseller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

/** Who may look at, or act on, a customer's live connection. */
class CustomerNetworkAccessTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private \Mockery\MockInterface $router;

    protected function setUp(): void
    {
        parent::setUp();
        $this->router = \Mockery::mock(MikrotikController::class)->makePartial();
        $this->app->instance(MikrotikController::class, $this->router);
    }

    private function user(string ...$permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function reseller(): User
    {
        $user = $this->user('edit-customer', 'mikrotik-setup');
        $user->assignRole(Role::findOrCreate('Reseller', 'web'));
        Reseller::create(['user_id' => $user->id, 'commission_percentage' => 0, 'balance' => 0, 'status' => 'active']);

        return $user->fresh();
    }

    private function kick(User $user, string $customerId)
    {
        return $this->actingAs($user)->postJson('/network/kick-session', ['customer_unique_id' => $customerId]);
    }

    public function test_staff_need_permission(): void
    {
        $customer = $this->customer();
        $this->router->shouldReceive('kickPppActiveSession')->twice()->with('lab', 'user1')->andReturn(['status' => true, 'message' => 'ok']);

        $this->kick($this->user('sms-setup'), $customer->customer_unique_id)->assertForbidden()->assertJson(['status' => false]);
        $this->kick($this->user('edit-customer'), $customer->customer_unique_id)->assertOk();
        $this->kick($this->user('mikrotik-setup'), $customer->customer_unique_id)->assertOk();
    }

    public function test_a_reseller_reaches_own_customers_only(): void
    {
        $reseller = $this->reseller();
        $own = $this->customer(['reseller_id' => $reseller->reseller->id]);
        $other = $this->customer();
        $own->pppUser->update(['ppp_remote_ip' => '10.0.0.2']);
        $this->router->shouldReceive('kickPppActiveSession')->once()->with('lab', 'user1')->andReturn(['status' => true, 'message' => 'ok']);
        $this->router->shouldReceive('pingFromRouter')->once()->with('lab', '10.0.0.2', 4)->andReturn(['status' => true]);

        $this->kick($reseller, $own->customer_unique_id)->assertOk();
        $this->kick($reseller, $other->customer_unique_id)->assertNotFound();
        $this->postJson('/network/ping-customer', ['customer_unique_id' => $own->customer_unique_id])->assertOk();
        $this->postJson('/network/ping-customer', ['customer_unique_id' => $other->customer_unique_id])->assertNotFound();
        $this->postJson('/network/ping-customer', ['customer_unique_id' => ['x']])->assertUnprocessable();
        $this->getJson('/network/router-health?router_name=lab')->assertForbidden();
    }

    public function test_router_health_is_for_router_staff(): void
    {
        $this->customer();
        $this->router->shouldReceive('singleRead')->once()->andReturn([['uptime' => '1d']]);

        $this->actingAs($this->user('edit-customer'))->getJson('/network/router-health')->assertForbidden();
        $this->actingAs($this->user('mikrotik-setup'))->getJson('/network/router-health')->assertOk()->assertJsonPath('resources.uptime', '1d');
    }

    public function test_a_portal_customer_cannot_choose_the_monitored_interface(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer->pppUser, 'ppp');
        $this->router->shouldReceive('getInterfaces')->andReturn([['name' => '<pppoe-user1>']]);

        foreach (['selectedInterface' => 'ether1', 'selectedRouter' => 'other'] as $property => $value) {
            try {
                Livewire::test(PortalTrafficMonitor::class)->set($property, $value);
                $this->fail("{$property} is writable from the browser.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_portal_customer_never_gets_another_customers_interface(): void
    {
        $ali = $this->customer();
        $ali->pppUser->update(['username' => 'ali']);
        $this->customer()->pppUser->update(['username' => 'ali-1']);
        $this->actingAs($ali->pppUser->fresh(), 'ppp');
        $interfaces = [];
        $this->router->shouldReceive('getInterfaces')->andReturnUsing(function () use (&$interfaces) {
            return array_map(fn ($name) => compact('name'), $interfaces);
        });

        foreach ([
            '<pppoe-ali>' => ['<pppoe-alim>', '<pppoe-ali-1>'],
            '<pppoe-ali-2>' => ['<pppoe-ali-1>', '<pppoe-ali-2>'],
            '<PPPoE-Ali>' => ['<pppoe-ali-2>', '<PPPoE-Ali>'],
        ] as $expected => $interfaces) {
            Livewire::test(PortalTrafficMonitor::class)->assertSet('selectedInterface', $expected);
        }
    }

    public function test_a_portal_login_keeps_the_pppoe_password_readable(): void
    {
        $secret = $this->customer()->pppUser;

        // The second value is an account an earlier login already turned into a hash.
        foreach (['line-pass', bcrypt('line-pass')] as $stored) {
            $secret->update(['password' => $stored]);
            $this->assertTrue(\Illuminate\Support\Facades\Auth::guard('ppp')->attempt(['username' => $secret->username, 'password' => 'line-pass']));
            $this->assertSame('line-pass', $secret->fresh()->password);
        }
        $this->assertFalse(\Illuminate\Support\Facades\Auth::guard('ppp')->attempt(['username' => $secret->username, 'password' => 'wrong']));
    }
}
