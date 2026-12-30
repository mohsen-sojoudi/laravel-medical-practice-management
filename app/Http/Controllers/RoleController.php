<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRolePermissionsRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\RoleManagementService;
use Illuminate\Http\JsonResponse;

class RoleController extends Controller
{
    public function __construct(private RoleManagementService $roles) {}

    public function index()
    {
        return RoleResource::collection($this->roles->all());
    }

    public function show(int $id): RoleResource
    {
        return new RoleResource($this->roles->find($id));
    }

    public function permissions(): JsonResponse
    {
        return response()->json(['data' => $this->roles->permissions()]);
    }

    public function updatePermissions(UpdateRolePermissionsRequest $request, int $id): RoleResource
    {
        $role = Role::query()->where('guard_name', 'web')->findOrFail($id);
        $updated = $this->roles->syncPermissions($role, $request->validated('permissions'), $request->user());

        return new RoleResource($updated);
    }
}
