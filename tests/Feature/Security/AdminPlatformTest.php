<?php

namespace Tests\Feature\Security;

use App\Livewire\Admin\PluginManager;
use App\Livewire\MainSiteSetup;
use App\Models\MainSiteData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPlatformTest extends TestCase
{
    use RefreshDatabase;

    /** A throwaway folder inside the site; the only thing a failing traversal check could touch. */
    private string $scratch;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['*' => Http::response([], 404)]);
        Process::fake();
        Role::create(['name' => 'Super Admin']);
        Permission::create(['name' => 'site-setup']);
        Permission::create(['name' => 'plugin-manager']);

        $this->scratch = storage_path('framework/testing/admin-platform');
        File::ensureDirectoryExists($this->scratch);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->scratch);
        parent::tearDown();
    }

    private function staff(array $permissions = [], array $roles = []): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $user->assignRole($roles);

        return $user;
    }

    public function test_site_setup_does_not_open_the_plugin_manager(): void
    {
        $this->actingAs($this->staff(['site-setup']));
        // It is embedded in Site Settings, so the page opens but shows and does nothing.
        Livewire::test(PluginManager::class)->assertOk()->assertSee('You do not have permission to manage plugins.')
            ->call('uninstallPlugin', 'no-such-plugin')->assertForbidden();

        $this->actingAs($this->staff([], ['Super Admin']));
        Livewire::test(PluginManager::class)->assertOk()->assertDontSee('You do not have permission to manage plugins.')
            ->call('uninstallPlugin', 'no-such-plugin')->assertSet('errorMessage', 'Plugin directory for [no-such-plugin] not found.');
    }

    #[DataProvider('pathSlugs')]
    public function test_plugin_actions_refuse_paths(string $slug): void
    {
        $this->actingAs($this->staff([], ['Super Admin']));

        foreach (['uninstallPlugin', 'runMigrations', 'pullGitUpdate', 'openPluginChangelog'] as $action) {
            Livewire::test(PluginManager::class)->call($action, $slug)->assertSet('errorMessage', 'Invalid plugin name.');
        }
        Livewire::test(PluginManager::class)->set('activeChangelog', ['type' => 'plugin', 'slug' => $slug])->call('applyUpdate')
            ->assertSet('errorMessage', 'Invalid plugin name.');

        $this->assertDirectoryExists($this->scratch);
    }

    public static function pathSlugs(): array
    {
        return [
            'slash' => ['../storage/framework/testing/admin-platform'],
            'backslash' => ['..\\storage\\framework\\testing\\admin-platform'],
        ];
    }

    public function test_a_plain_plugin_name_still_reaches_the_action(): void
    {
        $this->actingAs($this->staff([], ['Super Admin']));

        Livewire::test(PluginManager::class)->call('runMigrations', 'no-such-plugin')
            ->assertSet('errorMessage', 'No database migrations found for [no-such-plugin].');
    }

    public function test_a_license_key_cannot_add_settings_to_the_env_file(): void
    {
        $store = new ReflectionMethod(PluginManager::class, 'storeLicenseKey');
        $site = base_path();
        File::put($this->scratch.'/.env', "APP_NAME=x\n");

        // Work on a copy so that the real .env is never at risk.
        $this->app->setBasePath($this->scratch);
        try {
            $this->assertFalse($store->invoke(new PluginManager, 'demo', "a\"\nAPP_DEBUG=\"true"));
            $this->assertFalse($store->invoke(new PluginManager, 'demo', 'a${DB_PASSWORD}'));
            $this->assertFalse($store->invoke(new PluginManager, "demo\nX", 'abc'));
            $this->assertSame("APP_NAME=x\n", File::get($this->scratch.'/.env'));

            $this->assertTrue($store->invoke(new PluginManager, 'demo', 'AB-12'));
            $this->assertStringContainsString('PLUGIN_LICENSE_DEMO="AB-12"', File::get($this->scratch.'/.env'));
        } finally {
            $this->app->setBasePath($site);
        }
    }

    public function test_backups_are_for_super_admins_and_only_named_sql_files(): void
    {
        $this->actingAs($this->staff(['site-setup']));
        foreach (['restoreFromBackup', 'deleteBackupFile', 'downloadBackupFile'] as $action) {
            Livewire::test(MainSiteSetup::class)->assertOk()->call($action, 'missing.sql')->assertForbidden();
        }

        $path = new ReflectionMethod(MainSiteSetup::class, 'backupPath');
        foreach (['../composer.json', '../.env', 'router.rsc', 'missing.sql', ['a.sql']] as $name) {
            $this->assertNull($path->invoke(new MainSiteSetup, $name));
        }

        $this->actingAs($this->staff([], ['Super Admin']));
        Livewire::test(MainSiteSetup::class)->call('restoreFromBackup', 'missing.sql')->assertOk();
    }

    public function test_program_detection_is_not_callable_from_the_browser(): void
    {
        $this->actingAs($this->staff([], ['Super Admin']));

        $this->expectException(MethodNotFoundException::class);
        Livewire::test(MainSiteSetup::class)->call('autoDetectMysqlPath', 'no-such-program');
    }

    public function test_the_configured_mysql_directory_must_be_local_and_outside_the_site(): void
    {
        $file = 'mysqldump'.(PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
        $resolve = fn () => (new ReflectionMethod(MainSiteSetup::class, 'mysqlBinary'))->invoke(new MainSiteSetup, 'mysqldump');
        $allowed = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('mysql');
        File::ensureDirectoryExists($allowed);
        File::put($this->scratch.'/'.$file, '');
        File::put($allowed.'/'.$file, '');

        try {
            MainSiteData::setValue('mysql_binary_path', $this->scratch);
            $this->assertNotSame(realpath($this->scratch.'/'.$file), $resolve());

            MainSiteData::setValue('mysql_binary_path', '\\\\192.0.2.1\\share');
            $this->assertStringNotContainsString('192.0.2.1', $resolve());

            MainSiteData::setValue('mysql_binary_path', $allowed.DIRECTORY_SEPARATOR);
            $this->assertSame(realpath($allowed.'/'.$file), $resolve());
        } finally {
            File::deleteDirectory($allowed);
        }
    }

    public function test_svg_uploads_are_refused_and_png_is_accepted(): void
    {
        config(['filament.default_filesystem_disk' => 'public']);
        Storage::fake('public');
        $this->actingAs($this->staff(['site-setup']));
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        Livewire::test(MainSiteSetup::class)->set('data.site_logo', [$svg])->call('save')->assertHasErrors();
        $this->assertSame([], Storage::disk('public')->allFiles('brand'));

        Livewire::test(MainSiteSetup::class)->set('data.site_logo', [UploadedFile::fake()->image('logo.png')])->call('save')
            ->assertHasNoErrors();
        $this->assertCount(1, Storage::disk('public')->allFiles('brand'));
    }
}
