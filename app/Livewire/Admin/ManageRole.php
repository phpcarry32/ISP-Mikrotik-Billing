<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ManageRole extends Component
{
    use WithoutUrlPagination, WithPagination;

    public $roleType;

    public $name;

    public $search;

    public $permissionList = [];

    public $permissions = [];

    #[Locked]
    public $roleId;

    public $perPage = 10;

    public $confirmingRole = false;

    protected $listeners = ['roleEdit' => 'editRole', 'roleDelete' => 'deleteRole'];

    public function mount()
    {
        if (! hasAccess(['Super Admin'], ['create-user-role', 'edit-user-role', 'view-user-role', 'delete-user-role'])) {
            abort(403, 'Unauthorized Access.');
        }
    }

    /** Roles the application relies on by name; the list never offers to change them. */
    private function isProtected(?string $name): bool
    {
        return in_array(strtolower(trim((string) $name)), ['super admin', 'reseller'], true);
    }

    public function newRole()
    {
        if (abortIfNoAccess(['Super Admin'], ['create-user-role'], 'You do not have permission to create roles.')) {
            return;
        }

        $this->reset(['roleType', 'roleId', 'name', 'permissions']);
        $this->permissionList = Permission::all();
        $this->roleType = 'Create New Role';
        $this->confirmingRole = true;
    }

    public function editRole($roleId)
    {
        if (abortIfNoAccess(['Super Admin'], ['edit-user-role'], 'You do not have permission to edit roles.')) {
            return;
        }

        $role = Role::find($roleId);
        if (! $role) {
            session()->flash('error', 'Role not found.');

            return;
        }

        if ($this->isProtected($role->name)) {
            session()->flash('error', "{$role->name} role cannot be edited.");

            return;
        }

        $this->roleType = 'Edit Role';
        $this->roleId = $roleId;
        $this->name = $role->name;
        $this->permissions = $role->permissions->pluck('id')->toArray();
        $this->permissionList = Permission::all();
        $this->confirmingRole = true;
    }

    public function saveRole()
    {
        if (abortIfNoAccess(['Super Admin'], [$this->roleId ? 'edit-user-role' : 'create-user-role'], 'You do not have permission to save roles.')) {
            return;
        }

        $this->validate([
            'name' => 'required|unique:roles,name,'.($this->roleId ?? 'NULL').'|max:255',
            'permissions' => 'array',
            'permissions.*' => 'integer',
        ]);

        $role = $this->roleId ? Role::find($this->roleId) : null;
        if ($this->roleId && ! $role) {
            session()->flash('error', 'Role not found.');

            return;
        }
        if ($this->isProtected($this->name) || $this->isProtected($role?->name)) {
            session()->flash('error', 'This role cannot be created or edited.');

            return;
        }

        $permissions = Permission::where('guard_name', 'web')->whereIn('id', $this->permissions)->get();

        // Permissions the role already has may stay; new ones must be held by the signed-in user.
        if (! auth()->user()->hasRole('Super Admin')) {
            $allowed = auth()->user()->getAllPermissions()->pluck('id')->merge($role?->permissions->pluck('id') ?? []);
            if ($permissions->pluck('id')->diff($allowed)->isNotEmpty()) {
                $this->addError('permissions', 'You cannot grant permissions you do not have.');
                flash()->error('You cannot grant permissions you do not have.');

                return;
            }
        }

        if ($role) {
            $role->name = $this->name;
            $role->syncPermissions($permissions);
            $role->save();
            flash()->success('Role updated successfully.');
        } else {
            $role = Role::create(['guard_name' => 'web', 'name' => $this->name]);
            $role->syncPermissions($permissions);
            flash()->success('Role created successfully.');
        }

        $this->confirmingRole = false;
    }

    public function deleteRole($roleId, $roleName)
    {
        if (abortIfNoAccess(['Super Admin'], ['delete-user-role'], 'You do not have permission to delete roles.')) {
            return;
        }
        $roleName = Role::find($roleId)?->name;
        if ($roleName === null || $this->isProtected($roleName)) {
            session()->flash('error', $roleName === null ? 'Role not found.' : "{$roleName} role cannot be deleted.");

            return;
        }
        $this->roleId = $roleId;
        sweetalert()
            ->option('confirmButtonText', 'Yes')
            ->showDenyButton()
            ->warning(
                "Are you sure you want to delete this '{$roleName}' role?",
                ['title' => 'Confirm Deletion']
            );
    }

    #[On('sweetalert:confirmed')]
    public function onConfirmed(array $payload = []): void
    {
        if (abortIfNoAccess(['Super Admin'], ['delete-user-role'], 'You do not have permission to delete roles.')) {
            return;
        }

        try {
            if (! $this->roleId) {
                session()->flash('error', 'No role selected for deletion.');

                return;
            }

            $role = Role::find($this->roleId);

            if (! $role) {
                session()->flash('error', 'Role not found.');
                $this->roleId = null;

                return;
            }

            if ($this->isProtected($role->name)) {
                session()->flash('error', "{$role->name} role cannot be deleted.");
                $this->roleId = null;

                return;
            }

            $role->delete();
            $this->roleId = null;

            session()->flash('success', 'Role successfully deleted.');
        } catch (\Throwable $e) {
            Log::error('Role deletion failed: '.$e->getMessage());
            session()->flash('error', 'The role could not be deleted.');
        }
    }

    #[On('sweetalert:denied')]
    public function onDeny(array $payload): void
    {
        session()->flash('info', 'Deletion cancelled.');
    }

    public function render()
    {
        $roles = Role::where('name', '!=', 'Reseller')->orderBy('id')->paginate($this->perPage);

        return view('livewire.admin.role.manage-role', ['roles' => $roles])->layout('layouts.app');
    }
}
