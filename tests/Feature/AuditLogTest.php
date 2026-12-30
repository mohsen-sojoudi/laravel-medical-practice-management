<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test audit event creation and sensitive data filtering.
     */
    public function test_audit_log_service_records_events_and_removes_sensitive_data(): void
    {
        $user = User::factory()->create();

        $service = app(AuditLogService::class);

        $log = $service->record(
            'patient.test',
            null,
            [
                'source' => 'api',
                'password' => 'secret123',
                'phone' => '09120000000',
                'nested' => [
                    'action' => 'view',
                    'email' => 'test@example.com',
                ],
            ],
            null,
            $user
        );

        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'user_id' => $user->id,
            'event' => 'patient.test',
        ]);

        $this->assertSame([
            'source' => 'api',
            'nested' => [
                'action' => 'view',
            ],
        ], $log->properties);
    }

    /**
     * Test that users without permission cannot access audit logs.
     */
    public function test_user_without_permission_cannot_view_audit_logs(): void
    {
        $user = User::factory()->create();

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'patient.viewed',
            'properties' => ['source' => 'api'],
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs')
            ->assertForbidden();
    }

    /**
     * Test that authorized users can view audit logs.
     */
    public function test_user_with_permission_can_view_audit_logs(): void
    {
        $user = User::factory()->create();

        $permission = Permission::findOrCreate(
            'audit-logs.view',
            'web'
        );

        $user->givePermissionTo($permission);

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'patient.viewed',
            'properties' => ['source' => 'api'],
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs')
            ->assertOk()
            ->assertJsonPath('data.0.event', 'patient.viewed');
    }
}
