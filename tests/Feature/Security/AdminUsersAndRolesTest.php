<?php

namespace Tests\Feature\Security;

use App\Livewire\Admin\ManageRole;
use App\Livewire\Admin\ManageUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUsersAndRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Super Admin', 'Support', 'Reseller'] as $role) {
            Role::create(['name' => $role]);
        }
        foreach (['view-user', 'create-user', 'edit-user', 'delete-user', 'create-user-role', 'edit-user-role', 'delete-user-role', 'all-customer', 'sms-setup'] as $permission) {
            Permission::create(['name' => $permission]);
        }
    }

    private function staff(array $permissions = [], array $roles = []): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $user->assignRole($roles);

        return $user;
    }

    private function fillUser($component, array $roles)
    {
        return $component->set('name', 'New Person')->set('email', 'new.person@gmail.com')->set('mobile', null)
            ->set('password', 'long-password')->set('password_confirmation', 'long-password')->set('roles', $roles);
    }

    private function requireDns(): void
    {
        if (! @checkdnsrr('gmail.com', 'MX')) {
            $this->markTestSkipped('The email rule needs DNS.');
        }
    }

    public function test_saving_or_deleting_a_user_needs_the_matching_permission(): void
    {
        $this->requireDns();
        $target = $this->staff([], ['Support']);
        $this->actingAs($this->staff(['view-user']));

        $this->fillUser(Livewire::test(ManageUser::class), ['Support'])->call('submitUser');
        $this->assertDatabaseMissing('users', ['email' => 'new.person@gmail.com']);

        // edit-user selects the target; the delete confirmation still has to be refused.
        $this->actingAs($this->staff(['edit-user']));
        Livewire::test(ManageUser::class)->call('editUser', $target->id)->assertSet('userId', $target->id)->call('onConfirmed', []);
        $this->assertModelExists($target);

        $this->actingAs($this->staff(['view-user', 'delete-user']));
        Livewire::test(ManageUser::class)->call('deleteUser', $target->id, 'x', 'x')->call('onConfirmed', []);
        $this->assertModelMissing($target);
    }

    public function test_the_browser_cannot_choose_the_user_id(): void
    {
        $this->actingAs($this->staff([], ['Super Admin']));

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(ManageUser::class)->set('userId', 1);
    }

    public function test_a_permitted_user_can_create_and_edit_users(): void
    {
        $this->requireDns();
        $this->actingAs($this->staff(['create-user', 'edit-user']));

        $this->fillUser(Livewire::test(ManageUser::class)->call('newUser'), ['Support'])->call('submitUser')->assertHasNoErrors();
        $created = User::where('email', 'new.person@gmail.com')->firstOrFail();
        $this->assertTrue($created->hasRole('Support'));

        // An edit without a password keeps the old one.
        Livewire::test(ManageUser::class)->call('editUser', $created->id)->set('name', 'Renamed')->set('mobile', null)
            ->call('submitUser')->assertHasNoErrors();
        $this->assertSame('Renamed', $created->fresh()->name);
        $this->assertSame($created->password, $created->fresh()->password);
    }

    public function test_adding_a_user_after_a_cancelled_edit_does_not_overwrite_that_user(): void
    {
        $target = $this->staff([], ['Support']);
        $this->actingAs($this->staff(['create-user', 'edit-user']));

        Livewire::test(ManageUser::class)->call('editUser', $target->id)->call('newUser')
            ->assertSet('userId', null)->assertSet('email', null)->assertSet('roles', []);
    }

    #[DataProvider('superAdminSpellings')]
    public function test_only_a_super_admin_can_grant_super_admin(string $name): void
    {
        $this->requireDns();
        // MySQL compares names without case; SQLite has to be told to.
        DB::statement('DROP INDEX IF EXISTS roles_name_guard_name_unique');
        DB::statement('ALTER TABLE roles RENAME COLUMN name TO name_old');
        DB::statement("ALTER TABLE roles ADD COLUMN name VARCHAR COLLATE NOCASE NOT NULL DEFAULT ''");
        DB::statement('UPDATE roles SET name = name_old');

        $this->actingAs($this->staff(['create-user']));
        $this->fillUser(Livewire::test(ManageUser::class), [$name])->call('submitUser')->assertHasNoErrors();
        $this->assertDatabaseMissing('users', ['email' => 'new.person@gmail.com']);

        $this->actingAs($this->staff([], ['Super Admin']));
        $this->fillUser(Livewire::test(ManageUser::class), [$name])->call('submitUser')->assertHasNoErrors();
        $this->assertTrue(User::where('email', 'new.person@gmail.com')->firstOrFail()->hasRole('Super Admin'));
    }

    public static function superAdminSpellings(): array
    {
        return [['Super Admin'], ['super admin']];
    }

    public function test_a_super_admin_cannot_be_edited_or_deleted_by_others(): void
    {
        $super = $this->staff([], ['Super Admin']);
        $this->actingAs($this->staff(['edit-user', 'delete-user']));

        Livewire::test(ManageUser::class)->call('editUser', $super->id)->assertSet('userId', null)
            ->call('deleteUser', $super->id, 'x', 'x')->assertSet('userId', null);
    }

    public function test_a_role_stronger_than_the_signed_in_user_cannot_be_assigned(): void
    {
        $this->requireDns();
        Role::create(['name' => 'Strong'])->givePermissionTo('all-customer');
        $this->actingAs($this->staff(['create-user']));

        $this->fillUser(Livewire::test(ManageUser::class), ['Strong'])->call('submitUser')->assertHasNoErrors();
        $this->assertDatabaseMissing('users', ['email' => 'new.person@gmail.com']);
    }

    public function test_only_held_permissions_can_be_granted_to_a_role(): void
    {
        $id = fn ($name) => Permission::findByName($name)->id;
        $support = Role::findByName('Support')->givePermissionTo('sms-setup');
        $this->actingAs($this->staff(['edit-user-role', 'all-customer']));

        Livewire::test(ManageRole::class)->call('editRole', $support->id)
            ->set('permissions', [$id('sms-setup'), $id('delete-user')])->call('saveRole')->assertHasErrors('permissions');
        $this->assertFalse($support->fresh()->hasPermissionTo('delete-user'));

        // Checkbox values arrive as text; a permission the role already had may stay.
        Livewire::test(ManageRole::class)->call('editRole', $support->id)
            ->set('permissions', [(string) $id('sms-setup'), (string) $id('all-customer')])->call('saveRole')->assertHasNoErrors();
        $this->assertEqualsCanonicalizing(['sms-setup', 'all-customer'], $support->fresh()->permissions->pluck('name')->all());
    }

    public function test_creating_a_role_needs_the_create_permission(): void
    {
        $this->actingAs($this->staff(['edit-user-role']));
        Livewire::test(ManageRole::class)->set('name', 'Extra')->call('saveRole');
        $this->assertDatabaseMissing('roles', ['name' => 'Extra']);

        $this->actingAs($this->staff(['create-user-role']));
        Livewire::test(ManageRole::class)->call('newRole')->set('name', 'Extra')->call('saveRole')->assertHasNoErrors();
        $this->assertDatabaseHas('roles', ['name' => 'Extra']);
    }

    public function test_deleting_a_role_uses_the_seeded_permission_and_protects_system_roles(): void
    {
        $support = Role::findByName('Support');
        $super = Role::findByName('Super Admin');

        $this->actingAs($this->staff(['edit-user-role']));
        Livewire::test(ManageRole::class)->call('editRole', $support->id)->call('onConfirmed');
        $this->assertModelExists($support);

        $this->actingAs($this->staff(['delete-user-role']));
        // The submitted name is not trusted.
        Livewire::test(ManageRole::class)->call('deleteRole', $super->id, 'Support')->call('onConfirmed');
        $this->assertModelExists($super);

        Livewire::test(ManageRole::class)->call('deleteRole', $support->id, 'Support')->call('onConfirmed');
        $this->assertModelMissing($support);
    }
}
