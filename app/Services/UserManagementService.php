<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(private AuditLogService $auditLogs) {}

    public function paginate(array $filters)
    {
        return User::query()
            ->with(['roles', 'doctor'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['role'] ?? null, fn (Builder $q, string $role) => $q->role($role))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor) {
            $roles = $data['roles'] ?? [];
            $doctorId = $data['doctor_id'] ?? null;
            unset($data['roles'], $data['doctor_id']);

            $user = User::create($data);
            $user->syncRoles($roles);
            $this->linkDoctor($user, $doctorId);

            $this->auditLogs->record('user.created', $user, [
                'roles' => $roles,
                'doctor_linked' => (bool) $doctorId,
            ], actor: $actor);

            return $user->load(['roles', 'doctor']);
        });
    }

    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $user->fill($data);
            $changed = array_keys($user->getDirty());
            if ($changed !== []) {
                $user->save();
            }

            if ($changed !== []) {
                $this->auditLogs->record('user.updated', $user, ['changed_fields' => $changed], actor: $actor);
            }

            return $user->load(['roles', 'doctor']);
        });
    }

    public function changeStatus(User $user, string $status, User $actor): User
    {
        return DB::transaction(function () use ($user, $status, $actor) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($user->is($actor) && $status === 'inactive') {
                throw ValidationException::withMessages(['status' => 'You cannot deactivate your own account.']);
            }
            $this->protectLastActiveAdmin($user, $status);

            if ($user->status !== $status) {
                $old = $user->status;
                $user->update(['status' => $status]);
                $this->auditLogs->record('user.status_changed', $user, ['from' => $old, 'to' => $status], actor: $actor);
            }

            return $user->load(['roles', 'doctor']);
        });
    }

    public function assignRoles(User $user, array $roles, User $actor): User
    {
        return DB::transaction(function () use ($user, $roles, $actor) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->protectLastActiveAdmin($user, in_array('admin', $roles, true) ? 'active' : 'inactive', ! in_array('admin', $roles, true));
            $user->syncRoles($roles);
            $this->auditLogs->record('user.roles_updated', $user, ['roles' => $roles], actor: $actor);

            return $user->load(['roles', 'doctor']);
        });
    }

    public function delete(User $user, User $actor): void
    {
        DB::transaction(function () use ($user, $actor) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($user->is($actor)) {
                throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
            }
            $this->protectLastActiveAdmin($user, 'inactive');
            $this->auditLogs->record('user.deleted', $user, ['source' => 'api'], actor: $actor);
            $user->tokens()->delete();
            $user->delete();
        });
    }

    private function linkDoctor(User $user, ?int $doctorId): void
    {
        if (! $doctorId) {
            return;
        }

        $doctor = Doctor::query()->lockForUpdate()->findOrFail($doctorId);
        if ($doctor->user_id && $doctor->user_id !== $user->id) {
            throw ValidationException::withMessages(['doctor_id' => 'This doctor profile is already linked to another user.']);
        }
        $doctor->user_id = $user->id;
        $doctor->save();
    }

    private function protectLastActiveAdmin(User $user, string $newStatus, bool $removingAdmin = false): void
    {
        if (! $user->hasRole('admin') || ($newStatus === 'active' && ! $removingAdmin)) {
            return;
        }

        $remaining = User::query()->where('status', 'active')->whereKeyNot($user->id)
            ->role('admin')->lockForUpdate()->count();
        if ($remaining < 1) {
            throw ValidationException::withMessages(['user' => 'The last active administrator cannot be deactivated, deleted, or demoted.']);
        }
    }
}
