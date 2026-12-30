<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    private const FORBIDDEN_KEYS = [
        'password',
        'token',
        'authorization',
        'email',
        'phone',
        'national_id',
        'date_of_birth',
        'address',
        'notes',
        'diagnosis',
        'prescription',
        'medical_history',
        'medical_record_number',
    ];

    public function record(
        string $event,
        ?Model $subject = null,
        array $properties = [],
        ?Request $request = null,
        ?User $actor = null
    ): AuditLog {
        $request ??= app()->bound('request') ? request() : null;

        return AuditLog::create([
            'user_id' => $actor?->getKey() ?? Auth::id(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $this->sanitize($properties),
            'ip_address' => $request?->ip(),
            'user_agent' => $request
                ? substr((string) $request->userAgent(), 0, 5000)
                : null,
        ]);
    }

    private function sanitize(array $properties): array
    {
        foreach ($properties as $key => $value) {
            if (in_array(
                strtolower((string) $key),
                self::FORBIDDEN_KEYS,
                true
            )) {
                unset($properties[$key]);

                continue;
            }

            if (is_array($value)) {
                $properties[$key] = $this->sanitize($value);
            }
        }

        return $properties;
    }
}
