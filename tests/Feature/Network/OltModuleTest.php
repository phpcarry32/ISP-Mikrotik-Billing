<?php

namespace Tests\Feature\Network;

use App\Models\OltConfigJob;
use App\Models\OltDevice;
use App\Models\OltOnu;
use App\Models\OltOpticalHistory;
use App\Models\OltPonPort;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class OltModuleTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private OltDevice $olt;

    private OltPonPort $pon;

    private OltOnu $onu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->olt = OltDevice::create(['name' => 'OLT-A', 'brand' => 'huawei', 'ip_address' => '192.0.2.10', 'password' => 'OltSecret7', 'status' => 'online']);
        $this->pon = OltPonPort::create(['olt_device_id' => $this->olt->id, 'frame_slot_port' => '0/1/1']);
        $this->onu = OltOnu::create(['olt_device_id' => $this->olt->id, 'olt_pon_port_id' => $this->pon->id, 'frame_slot_port' => '0/1/1', 'onu_id' => 3, 'sn' => 'HWTC0001', 'status' => 'unregistered']);

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('mikrotik-setup', 'web'));
        $this->actingAs($user->fresh());
    }

    #[DataProvider('brands')]
    public function test_unsupported_actions_say_so_and_store_nothing(string $brand): void
    {
        $this->olt->update(['brand' => $brand]);

        foreach (["onus/{$this->onu->id}/signal-check", "onus/{$this->onu->id}/reboot", "olts/{$this->olt->id}/sync"] as $action) {
            $this->from('/network/onus')->followingRedirects()->post("/network/{$action}")->assertOk()
                ->assertSee('is not supported for this OLT yet')->assertDontSee('alert-success');
        }
        $this->artisan('network:poll-signals')->assertSuccessful();

        $this->assertNull($this->onu->fresh()->rx_power);
        $this->assertSame(0, OltOpticalHistory::count());
        $this->assertSame(['failed'], OltConfigJob::pluck('status')->unique()->values()->all());
    }

    public static function brands(): array
    {
        return [['huawei'], ['vsol']];
    }

    public function test_linking_a_customer_does_not_claim_the_onu_is_online(): void
    {
        $customer = $this->customer();

        $this->from('/network/onus/pending')->followingRedirects()
            ->post('/network/onus/register', ['onu_id' => $this->onu->id, 'customer_unique_id' => $customer->customer_unique_id])
            ->assertOk()->assertSee('It was not configured on the OLT');

        $onu = $this->onu->fresh();
        $this->assertSame([$customer->customer_unique_id, 'user1', 'offline'], [$onu->customer_unique_id, $onu->pppoe_username, $onu->status]);
    }

    public function test_every_page_opens_and_shows_no_invented_values(): void
    {
        $customer = $this->customer();
        $pages = ['', '/olts', '/olts/create', "/olts/{$this->olt->id}", "/olts/{$this->olt->id}/edit", '/pons', "/pons/{$this->pon->id}",
            '/onus', '/onus/pending', "/onus/{$this->onu->id}", '/diagnostics?q='.$customer->customer_unique_id, '/diagnostics?q=HWTC0001', '/alarms', '/jobs'];

        foreach ([null, $customer->customer_unique_id] as $link) {
            $this->onu->update(['customer_unique_id' => $link]);
            foreach ($pages as $page) {
                $html = $this->get("/network{$page}")->assertOk()->getContent();
                foreach (['-19.5 dBm', '+2.5 dBm', 'OltSecret7'] as $bad) {
                    $this->assertStringNotContainsString($bad, $html, $page);
                }
            }
        }
        $this->get('/network/diagnostics?q=HWTC0001')->assertSee('1,000.00');
        $this->get("/network/onus/{$this->onu->id}")->assertSee('not supported yet')->assertSee('HWTC0001');
    }

    public function test_editing_an_olt_keeps_secrets_left_blank(): void
    {
        $this->put("/network/olts/{$this->olt->id}", ['name' => 'OLT-B', 'brand' => 'zte', 'ip_address' => '192.0.2.11', 'password' => '', 'snmp_community' => ''])
            ->assertRedirect()->assertSessionHasNoErrors();

        $olt = $this->olt->fresh();
        $this->assertSame(['OLT-B', 'OltSecret7', 'public'], [$olt->name, $olt->password, $olt->snmp_community]);
    }
}
