<?php

namespace Tests\Feature\Network;

use App\Http\Controllers\MikrotikController;
use App\Livewire\Mikrotik as Setup;
use App\Livewire\MikrotikSync;
use App\Models\HotspotVoucher;
use App\Models\MainSiteData;
use App\Models\MikrotikLog;
use App\Models\PermittedUrl;
use App\Models\Reseller;
use App\Models\RouterList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RouterSetupTest extends TestCase
{
    use RefreshDatabase;

    /** Commands the fake router accepted. */
    private array $sent = [];

    /** Text of the error for matching commands, e.g. ['nat remove' => 'timeout']. */
    private array $refuse = [];

    private array $rows = [];

    private RouterList $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = RouterList::create(['router_name' => 'lab', 'ip_address' => '192.0.2.1', 'username' => 'x', 'password' => 'x', 'ssh_port' => 22, 'action' => 'connected']);

        $mock = \Mockery::mock(MikrotikController::class)->makePartial();
        $mock->shouldReceive('singleRead')->andReturnUsing(fn ($router, $path) => $this->rows[$path] ?? []);
        $mock->shouldReceive('singleWrite')->andReturnUsing(function ($router, $command) {
            foreach ($this->refuse as $part => $error) {
                if (str_contains($command, $part)) {
                    throw new \Exception($error);
                }
            }
            $this->sent[] = $command;

            return 'OK';
        });
        $this->app->instance(MikrotikController::class, $mock);
    }

    private function staff(): User
    {
        Permission::findOrCreate('mikrotik-setup', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('mikrotik-setup');
        $this->actingAs($user);

        return $user;
    }

    public static function pages(): array
    {
        $pages = [MikrotikSync::class, Setup\BackupManager::class, Setup\FirewallSetup::class, Setup\HotspotManager::class,
            Setup\InterfaceSetup::class, Setup\IpSetup::class, Setup\OvpnSetup::class, Setup\PppoeSetup::class, Setup\QueueSetup::class,
            Setup\RadiusSetup::class, Setup\RouterLogViewer::class, Setup\TrafficMonitor::class, Setup\VpnSetup::class, Setup\WalledGardenSetup::class];

        return array_combine(array_map('class_basename', $pages), array_map(fn ($p) => [$p], $pages));
    }

    #[DataProvider('pages')]
    public function test_router_pages_are_for_permitted_staff_only(string $page): void
    {
        Permission::findOrCreate('mikrotik-setup', 'web');
        $this->actingAs(User::factory()->create());
        Livewire::test($page)->assertForbidden();

        $reseller = $this->staff();
        Reseller::create(['user_id' => $reseller->id, 'commission_percentage' => 0, 'balance' => 0, 'status' => 'active']);
        $this->actingAs($reseller->fresh());
        Livewire::test($page)->assertForbidden();

        $this->assertSame([], $this->sent);
    }

    public function test_losing_the_permission_stops_an_open_page(): void
    {
        $user = $this->staff();
        $page = Livewire::test(Setup\WalledGardenSetup::class)->assertOk()->set('url_or_ip', 'example.com');

        $user->revokePermissionTo('mikrotik-setup');
        $this->actingAs($user->fresh());

        $page->call('addPermitted')->assertForbidden();
        $this->assertSame([], $this->sent);
    }

    // ── Logs ────────────────────────────────────────────────────────────────

    public function test_pruning_logs_never_deletes_recent_ones(): void
    {
        $this->staff();
        $log = fn (int $days) => MikrotikLog::forceCreate(['router_name' => 'lab', 'message' => "m{$days}", 'topics' => 'info', 'created_at' => now()->subDays($days), 'updated_at' => now()]);
        $log(1);
        $log(40);

        MainSiteData::setValue('log_retention_days', '0');
        Livewire::test(Setup\RouterLogViewer::class)->call('clearOldLogs');
        $this->assertSame(2, MikrotikLog::count());

        MainSiteData::where('type', 'log_retention_days')->delete();
        \Cache::flush();
        Livewire::test(Setup\RouterLogViewer::class)->call('clearOldLogs');
        $this->assertSame(['m1'], MikrotikLog::pluck('message')->all());
    }

    // ── Walled garden ───────────────────────────────────────────────────────

    #[DataProvider('badTargets')]
    public function test_walled_garden_rejects_anything_but_a_host_or_address(string $type, string $value): void
    {
        $this->staff();

        Livewire::test(Setup\WalledGardenSetup::class)->set('type', $type)->set('url_or_ip', $value)
            ->call('addPermitted')->assertHasErrors('url_or_ip');

        $this->assertSame([], $this->sent);
        $this->assertSame(0, PermittedUrl::count());
    }

    public static function badTargets(): array
    {
        return [['url', 'a.com; /system reset'], ['url', 'a.com [/user remove 0]'], ['url', "a.com\nb.com"], ['ip', '1.2.3.999'], ['ip', '10.0.0.0/33'], ['ip', 'example.com']];
    }

    public function test_walled_garden_entry_is_quoted_and_saved(): void
    {
        $this->staff();

        Livewire::test(Setup\WalledGardenSetup::class)->set('url_or_ip', 'https://Pay.Example.com/x?y=1')->set('comment', 'a" $x ; /quit')
            ->call('addPermitted')->assertHasNoErrors();

        $this->assertSame([
            '/ip hotspot walled-garden add dst-host="pay.example.com" comment="a\" \$x ; /quit"',
            '/ip firewall address-list add list=PERMITTED_URLS address="pay.example.com" comment="a\" \$x ; /quit"',
        ], $this->sent);
        $this->assertSame('pay.example.com', PermittedUrl::first()->url_or_ip);
    }

    public function test_walled_garden_entry_is_kept_when_the_router_cannot_remove_it(): void
    {
        $this->staff();
        $entry = PermittedUrl::create(['router_id' => $this->router->id, 'url_or_ip' => 'a.com', 'type' => 'url']);

        $this->refuse = ['address-list remove' => 'connection lost'];
        Livewire::test(Setup\WalledGardenSetup::class)->call('deletePermitted', $entry->id);
        $this->assertNotNull($entry->fresh());

        // A router without the hotspot package has nothing to remove there.
        $this->refuse = ['walled-garden remove' => 'bad command name hotspot (line 1 column 5)'];
        Livewire::test(Setup\WalledGardenSetup::class)->call('deletePermitted', $entry->id);
        $this->assertNull($entry->fresh());
    }

    public function test_router_setup_validates_and_quotes_its_input(): void
    {
        $this->staff();
        $this->rows['/ppp/profile/print'] = [['name' => 'default'], ['name' => '20M']];

        $page = Livewire::test(Setup\WalledGardenSetup::class)->assertSet('routerProfiles', ['default', '20M', 'Expired'])
            ->set('portal_ip', '192.0.2.9')
            ->set('expired_speed', '1M/1M" comment="x')->call('runRouterSetup')->assertHasErrors('expired_speed');
        $this->assertSame([], $this->sent);

        // Both profiles exist already: RouterOS words that differently per menu.
        $this->refuse = [
            '/ppp profile add' => 'failure: profile with the same name already exists',
            'user profile add' => 'failure: already have user profile with this name',
        ];
        $page->set('expired_speed', '128k/128k')->set('expired_profile_name', 'custom_new_profile')->set('custom_profile_name', 'Due "$x"')
            ->call('runRouterSetup')->assertHasNoErrors();

        $this->assertContains('/ppp profile set [find name="Due \"\$x\""] rate-limit="128k/128k" address-list=EXPIRED_USERS', $this->sent);
        $this->assertContains('/ip hotspot user profile set [find name="Due \"\$x\""] address-list=EXPIRED_USERS rate-limit="128k/128k"', $this->sent);
        $this->assertSame('Due "$x"', MainSiteData::where('type', 'expired_profile_name')->first()->value);
    }

    // ── Firewall ────────────────────────────────────────────────────────────

    private function filterRule(string $id, string $chain, array $extra = []): array
    {
        return $extra + ['.id' => $id, 'chain' => $chain, 'action' => 'drop', 'disabled' => 'false', 'packets' => '1'];
    }

    public function test_firewall_actions_follow_the_rule_not_its_position(): void
    {
        $this->staff();
        $a = $this->filterRule('*1', 'input');
        $b = $this->filterRule('*2', 'forward');
        $this->rows['/ip/firewall/filter/print'] = [$a, $b];
        $page = Livewire::test(Setup\FirewallSetup::class);

        // Someone removed the first rule and traffic was counted since.
        $this->rows['/ip/firewall/filter/print'] = [['packets' => '900'] + $b];
        $page->call('removeFilter', 1);

        $this->assertSame(['/ip firewall filter remove numbers=*2'], $this->sent);
    }

    public function test_firewall_actions_refuse_a_changed_list(): void
    {
        $this->staff();
        $rules = [$this->filterRule('*1', 'input'), $this->filterRule('*2', 'forward')];
        $withoutIds = array_map(fn ($r, $i) => ['id' => (string) $i] + array_diff_key($r, ['.id' => 1]), $rules, [0, 1]);

        // Over SSH there is no id, only the position.
        $this->rows['/ip/firewall/filter/print'] = $withoutIds;
        $page = Livewire::test(Setup\FirewallSetup::class);
        $page->call('toggleFilter', 1, false);
        $this->assertSame(['/ip firewall filter disable numbers=1'], $this->sent);
        $this->rows['/ip/firewall/filter/print'] = [$withoutIds[1]];
        $page->call('removeFilter', 0)->call('removeFilter', 1)->call('removeFilter', 7)->call('moveUp', 'filter', 1)->call('moveDown', 'filter', 0);

        // The rule with this id was edited, or is gone.
        $this->rows['/ip/firewall/filter/print'] = $rules;
        $page = Livewire::test(Setup\FirewallSetup::class)->call('editFilter', $rules[0]);
        $this->rows['/ip/firewall/filter/print'] = [$this->filterRule('*1', 'input', ['action' => 'accept'])];
        $page->call('toggleFilter', 0, false)->call('toggleFilter', 1, false)->call('addFilterRule');

        $this->assertCount(1, $this->sent);
    }

    public function test_firewall_rules_can_be_moved_and_edited(): void
    {
        $this->staff();
        $rules = [$this->filterRule('*1', 'input'), $this->filterRule('*2', 'forward'), $this->filterRule('*3', 'output')];
        $this->rows['/ip/firewall/filter/print'] = $rules;

        Livewire::test(Setup\FirewallSetup::class)->call('moveUp', 'filter', 1)->call('moveDown', 'filter', 0)->call('moveDown', 'filter', 1)
            ->call('moveDown', 'filter', 2)->call('moveUp', 'raw', 1)
            ->call('editFilter', $rules[1])->set('f_comment', 'new')->call('addFilterRule')->assertHasNoErrors();

        $this->assertSame([
            '/ip firewall filter move numbers=*2 destination=*1',
            '/ip firewall filter move numbers=*1 destination=*3',
            '/ip firewall filter move numbers=*2',
            '/ip firewall filter set numbers=*2 chain="forward" action="drop" comment="new"',
        ], $this->sent);
    }

    public function test_address_list_accepts_addresses_only(): void
    {
        $this->staff();
        $page = Livewire::test(Setup\FirewallSetup::class)->set('al_list', 'blocked');

        foreach (['1.2.3', '1.2.3.4/40', '1.2.3.9-1.2.3.4', 'x; /quit', '1.2.3.4 list=other'] as $bad) {
            $page->set('al_address', $bad)->call('addToAddressList')->assertHasErrors('al_address');
        }
        $page->call('removeFromAddressList', 'blocked', '1.2.3.4] ; /quit');
        $this->assertSame([], $this->sent);

        foreach (['1.2.3.4', '10.0.0.0/8', '1.2.3.4-1.2.3.9', 'example.com'] as $good) {
            $page->set('al_address', $good)->call('addToAddressList')->assertHasNoErrors();
        }
        $this->assertCount(4, $this->sent);
    }

    // ── Queues ──────────────────────────────────────────────────────────────

    public function test_simple_queue_uses_target_and_moving_without_ids_is_refused(): void
    {
        $this->staff();
        $this->rows['/queue/simple/print'] = [['id' => '0', 'name' => 'a'], ['id' => '1', 'name' => 'b']];

        Livewire::test(Setup\QueueSetup::class)->call('moveUp', 'simple', 1)->call('moveDown', 'simple', 0)->assertOk()
            ->set('sq_name', 'c')->set('sq_target', '10.0.0.2/32')->call('addSimpleQueue')->assertHasNoErrors();

        $this->assertSame(['/queue simple add name="c" target="10.0.0.2/32" max-limit="10M/10M"'], $this->sent);
    }

    // ── Hotspot ─────────────────────────────────────────────────────────────

    private function voucher(string $code, array $extra = []): HotspotVoucher
    {
        return HotspotVoucher::create($extra + ['router_name' => 'lab', 'code' => $code, 'username' => $code, 'password' => 'p', 'profile' => 'default', 'batch_name' => 'B1', 'status' => 'unused', 'price' => 5]);
    }

    public function test_opening_the_hotspot_page_creates_nothing_on_the_router(): void
    {
        $this->staff();
        $this->voucher('v1', ['validity_duration' => '1h']);
        $this->voucher('v2', ['validity_duration' => '1d', 'validity_type' => 'realtime']);

        $page = Livewire::test(Setup\HotspotManager::class)->assertOk();
        $this->assertSame([], $this->sent);

        $page->call('forceSyncVouchers');
        $this->assertCount(2, $this->sent);
        $this->assertStringContainsString('name="v1" server=all profile="default" password="p" limit-uptime=1h comment="Synced: B1"', $this->sent[0]);
        $this->assertStringContainsString('comment="RT:1d"', $this->sent[1]);
        $this->assertStringNotContainsString('limit-uptime', $this->sent[1]);
    }

    public function test_voucher_sync_is_limited_per_click(): void
    {
        $this->staff();
        foreach (range(1, 103) as $i) {
            $this->voucher("v{$i}");
        }

        Livewire::test(Setup\HotspotManager::class)->call('forceSyncVouchers');

        $this->assertCount(100, $this->sent);
    }

    public function test_vouchers_stay_when_the_router_does_not_remove_them(): void
    {
        $this->staff();
        $a = $this->voucher('a');
        $b = $this->voucher('b');
        $this->refuse = ['hotspot user remove' => 'timeout'];

        $page = Livewire::test(Setup\HotspotManager::class);
        $page->call('removeUser', 'a')->call('deleteSingleVoucher', $a->id)->call('deleteVoucherBatch', 'B1')->call('deleteAllFilteredVouchers');
        $this->assertSame(2, HotspotVoucher::count());

        $this->refuse = ['hotspot user remove [find name="a"]' => 'timeout'];
        $page->call('deleteVoucherBatch', 'B1');
        $this->assertSame(['a'], HotspotVoucher::pluck('code')->all());
    }

    public function test_a_refused_hotspot_user_change_is_not_saved_and_a_used_voucher_stays_used(): void
    {
        $this->staff();
        $this->voucher('a', ['status' => 'used']);
        $user = ['.id' => '*1', 'name' => 'a', 'password' => 'p', 'profile' => 'default'];
        $this->rows['/ip/hotspot/user/print'] = [$user + ['uptime' => '5m']];
        $this->refuse = ['hotspot user set' => 'timeout'];

        $page = Livewire::test(Setup\HotspotManager::class)->call('editUserByName', 'a')->set('u_password', 'new')->call('addUser')->assertHasNoErrors();
        $this->assertSame('p', HotspotVoucher::first()->password);

        $this->refuse = [];
        $page->call('addUser')->assertHasNoErrors();
        $this->assertSame(['new', 'used'], [HotspotVoucher::first()->password, HotspotVoucher::first()->status]);

        $page->call('editUserByName', 'a')->set('u_limit_uptime', '1h /system reset')->call('addUser')->assertHasErrors('u_limit_uptime');
    }
}
