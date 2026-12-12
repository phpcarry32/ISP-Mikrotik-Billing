<?php

namespace Tests\Feature;

use App\Http\Controllers\MikrotikController;
use App\Models\RouterList;
use App\Services\MikrotikApiService;
use App\Services\MikrotikSSHService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouterCoreTest extends TestCase
{
    use RefreshDatabase;

    private function router(array $ports, ?callable $api = null, ?callable $ssh = null): object
    {
        RouterList::create(['router_name' => 'lab', 'ip_address' => '192.0.2.1', 'username' => 'x', 'password' => 'p'.uniqid(), 'action' => 'connected'] + $ports);

        return new class($api, $ssh) extends MikrotikController
        {
            public int $connects = 0;

            public array $sent = [];

            public function __construct(private $api, private $ssh) {}

            protected function makeApiService(string $ip, int $port, string $username, string $password, int $timeout): MikrotikApiService
            {
                $this->connects++;
                if (! $this->api) {
                    throw new \Exception('connection refused');
                }
                $service = \Mockery::mock(MikrotikApiService::class);
                $service->shouldReceive('executeCommand')->andReturnUsing(function (...$args) {
                    $this->sent[] = $args;

                    return ($this->api)(...$args);
                });

                return $service;
            }

            protected function makeSshService(string $ip, int $port, string $username, string $password, int $timeout): MikrotikSSHService
            {
                $this->connects++;
                if (! $this->ssh) {
                    throw new \Exception('connection refused');
                }
                $service = \Mockery::mock(MikrotikSSHService::class);
                $service->shouldReceive('executeCommand')->andReturnUsing(function ($cmd) {
                    $this->sent[] = $cmd;

                    return ($this->ssh)($cmd);
                });

                return $service;
            }
        };
    }

    private const API = ['api_port' => 8728, 'ssh_port' => null];

    private const SSH = ['api_port' => null, 'ssh_port' => 22];

    public function test_an_api_trap_is_a_failure(): void
    {
        $router = $this->router(self::API, fn ($cmd) => str_ends_with($cmd, '/print') ? [['.id' => '*1']] : ['after' => ['message' => 'input does not match any value of profile']]);

        $this->expectExceptionMessage('input does not match');
        $router->singleWrite('lab', '/ppp secret set [find name="a"] profile="Missing"');
    }

    public function test_an_api_error_string_is_a_failure(): void
    {
        $router = $this->router(self::API, fn () => 'Error: Stream timed out');

        $this->expectException(\Exception::class);
        $router->singleWrite('lab', '/ppp secret add name="a"');
    }

    public function test_changing_a_user_the_router_does_not_have_is_a_failure(): void
    {
        $router = $this->router(self::API, fn () => []);

        $this->assertSame('OK', $router->singleWrite('lab', '/ppp active remove [find name="gone"]'));
        $this->expectExceptionMessage('no such item');
        $router->singleWrite('lab', '/ppp secret set [find name="gone"] disabled=yes');
    }

    public function test_the_same_holds_over_ssh(): void
    {
        $router = $this->router(self::SSH, null, fn ($cmd) => str_contains($cmd, 'count-only') ? "0\r\n" : '');

        $this->expectExceptionMessage('no such ppp secret');
        $router->singleWrite('lab', '/ppp secret set [find name="gone"] disabled=yes');
    }

    public function test_a_lost_ssh_session_is_a_failure_and_is_not_reused(): void
    {
        $router = $this->router(self::SSH, null, fn () => throw new \Exception('SSH error: the connection to the router was lost.'));

        foreach ([1, 2] as $expectedConnects) {
            try {
                $router->singleWrite('lab', '/ppp secret add name="a"');
                $this->fail('A lost connection was reported as success.');
            } catch (\Exception $e) {
                $this->assertStringContainsString('lost', $e->getMessage());
            }
            $this->assertSame($expectedConnects, $router->connects);
        }
    }

    public function test_find_is_translated_for_the_api_with_every_condition_and_decoded_values(): void
    {
        $router = $this->router(self::API, fn ($cmd) => str_ends_with($cmd, '/print') ? [['.id' => '*1'], ['.id' => '*2']] : []);

        $router->singleWrite('lab', '/ip firewall address-list remove [find list="A B" address=10.0.0.1]');
        $this->assertSame(['/ip/firewall/address-list/print', [], ['list' => 'A B', 'address' => '10.0.0.1']], $router->sent[0]);
        $this->assertSame(['/ip/firewall/address-list/remove', ['.id' => '*1']], $router->sent[1]);
        $this->assertSame(['/ip/firewall/address-list/remove', ['.id' => '*2']], $router->sent[2]);

        $router->sent = [];
        $secret = 'p$[x] "q" \\z =1';
        $router->singleWrite('lab', '/ppp secret set [find name='.$router->mtQuote('a]b').'] password='.$router->mtQuote($secret));
        $this->assertSame(['name' => 'a]b'], $router->sent[0][2]);
        $this->assertSame($secret, $router->sent[1][1]['password']);
    }

    public function test_quoting_neutralises_substitution(): void
    {
        $this->assertSame('"\$(/system reset) \\\\ \""', (new MikrotikController)->mtQuote("\$(/system reset)\n \\ \""));
    }

    public function test_a_failed_read_is_not_remembered_as_empty(): void
    {
        $up = false;
        $router = $this->router(self::API, function () use (&$up) {
            return $up ? [['.id' => '*1', 'name' => 'a']] : 'Error: timeout';
        });

        $this->assertSame([], $router->singleRead('lab', '/ppp/secret/print', '', [], false));
        $up = true;
        $this->assertCount(1, $router->singleRead('lab', '/ppp/secret/print', '', [], false));
    }

    public function test_a_dead_router_is_not_dialled_for_every_read(): void
    {
        $router = $this->router(self::API);
        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($router->checkConnection('192.0.2.1', null, 8728, 'x', 'dead', '/x/print', null, [], false)['status']);
        }
        $this->assertSame(1, $router->connects);
    }

    public function test_only_the_flag_column_marks_a_secret_disabled(): void
    {
        $service = new class extends MikrotikSSHService
        {
            public function __construct() {}

            public function parse(string $out): array
            {
                return $this->parseTerseFormat($out);
            }
        };
        $rows = $service->parse(" 0   name=ALEX service=pppoe\n 1 X name=bob service=pppoe\n 2   ;;; XL plan name=eve profile=X10");

        $this->assertSame(['active', 'disable', 'active'], array_column($rows, 'status'));
    }
}
