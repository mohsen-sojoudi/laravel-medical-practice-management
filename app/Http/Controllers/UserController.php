<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignUserRolesRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserManagementService $users) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return UserResource::collection($this->users->paginate($filters));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->validated(), $request->user());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(string $uuid): UserResource
    {
        $user = User::query()->with(['roles', 'doctor'])->where('uuid', $uuid)->firstOrFail();

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, string $uuid): UserResource
    {
        $user = User::query()->where('uuid', $uuid)->firstOrFail();

        return new UserResource($this->users->update($user, $request->validated(), $request->user()));
    }

    public function updateStatus(UpdateUserStatusRequest $request, string $uuid): UserResource
    {
        $user = User::query()->where('uuid', $uuid)->firstOrFail();

        return new UserResource($this->users->changeStatus($user, $request->validated('status'), $request->user()));
    }

    public function assignRoles(AssignUserRolesRequest $request, string $uuid): UserResource
    {
        $user = User::query()->where('uuid', $uuid)->firstOrFail();

        return new UserResource($this->users->assignRoles($user, $request->validated('roles'), $request->user()));
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = User::query()->where('uuid', $uuid)->firstOrFail();
        $this->users->delete($user, $request->user());

        return response()->json(['message' => 'User deleted successfully.']);
    }
}
