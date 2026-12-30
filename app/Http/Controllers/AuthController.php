<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authenticate user and issue API token.
     */
    public function login(
        LoginRequest $request,
        AuditLogService $auditLogs
    ): JsonResponse {
        $credentials = $request->validated();

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if (
            ! $user ||
            $user->status !== 'active' ||
            ! Hash::check($credentials['password'], $user->password)
        ) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $token = DB::transaction(function () use (
            $user,
            $credentials,
            $request,
            $auditLogs
        ) {
            $token = $user->createToken(
                $credentials['device_name'] ?? 'medidesk-api'
            );

            $user->forceFill([
                'last_login_at' => now(),
            ])->save();

            $auditLogs->record(
                'user.login',
                $user,
                [
                    'method' => 'password',
                ],
                $request,
                $user
            );

            return $token;
        });

        return response()->json([
            'message' => 'Login successful.',
            'data' => [
                'user' => $user->fresh(),
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Return authenticated user.
     */
    public function me(): JsonResponse
    {
        return response()->json([
            'data' => auth()->user(),
        ]);
    }

    /**
     * Revoke current access token.
     */
    public function logout(
        AuditLogService $auditLogs
    ): JsonResponse {
        $user = auth()->user();

        DB::transaction(function () use ($user, $auditLogs) {

            $auditLogs->record(
                'user.logout',
                $user,
                [
                    'method' => 'api',
                ],
                request(),
                $user
            );

            $user->currentAccessToken()->delete();
        });

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }
}
