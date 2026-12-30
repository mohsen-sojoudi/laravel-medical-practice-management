<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleManagementService
{
    public function __construct(private AuditLogService $auditLogs) {}

    public function all()
    {
        return Role::query()->where('guard_name', 'web')
            ->with('permissions')->withCount('users')->orderBy('name')->get();
    }

    public function find(int $id): Role
    {
        return Role::query()->where('guard_name', 'web')->with('permissions')->withCount('users')->findOrFail($id);
    }

    public function permissions()
    {
        return Permission::query()->where('guard_name', 'web')->orderBy('name')->get(['id', 'name']);
    }

    public function syncPermissions(Role $role, array $permissions, User $actor): Role
    {
        if ($role->name === 'admin') {
            throw ValidationException::withMessages(['role' => 'The admin role permissions are managed by the system and cannot be changed through this endpoint.']);
        }

        return DB::transaction(function () use ($role, $permissions, $actor) {
            $role = Role::query()->where('guard_name', 'web')->lockForUpdate()->findOrFail($role->id);
            $role->syncPermissions($permissions);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->auditLogs->record('role.permissions_updated', $role, ['permissions' => $permissions], actor: $actor);

            return $role->load('permissions')->loadCount('users');
        });
    }
}
