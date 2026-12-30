<?php

namespace App\Services;

use App\Models\PracticeProfile;
use App\Models\PracticeSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PracticeSettingsService
{
    private const DEFAULTS = [
        'branding' => [
            'practice_name_fa' => '',
            'practice_name_en' => '',
            'doctor_name_fa' => '',
            'doctor_name_en' => '',
            'subtitle_fa' => 'سامانه مدیریت مطب',
            'subtitle_en' => 'Medical Practice Management',
        ],
        'general' => [
            'date_format' => 'Y-m-d',
            'time_format' => '24h',
        ],
        'appointments' => [
            'default_duration' => 30,
            'buffer_minutes' => 0,
            'cancellation_notice_hours' => 24,
        ],
        'billing' => [
            'invoice_prefix' => 'INV',
            'tax_enabled' => false,
            'tax_rate' => 0,
            'payment_due_days' => 14,
        ],
        'notifications' => [
            'appointment_reminders_enabled' => false,
            'reminder_hours_before' => 24,
        ],
    ];

    public function __construct(private AuditLogService $auditLogs) {}

    public function profile(): ?PracticeProfile
    {
        return PracticeProfile::query()->first();
    }

    public function updateProfile(array $data, User $actor): PracticeProfile
    {
        return DB::transaction(function () use ($data, $actor) {
            $profile = PracticeProfile::query()->lockForUpdate()->first();
            $profile ??= new PracticeProfile;

            $data['country_code'] = isset($data['country_code'])
                ? strtoupper($data['country_code']) : null;
            $data['currency'] = strtoupper($data['currency']);

            $profile->fill($data);
            $profile->save();

            $this->auditLogs->record(
                'practice.profile_updated',
                $profile,
                ['changed_fields' => array_keys($data)],
                actor: $actor
            );

            return $profile->refresh();
        });
    }

    public function settings(): array
    {
        $settings = self::DEFAULTS;

        foreach (PracticeSetting::query()->get() as $item) {
            if (array_key_exists($item->group, $settings)
                && array_key_exists($item->key, $settings[$item->group])) {
                $settings[$item->group][$item->key] = $item->value;
            }
        }

        return $settings;
    }

    public function updateSettings(array $groups, User $actor): array
    {
        $allowed = self::DEFAULTS;
        $unknown = [];

        foreach ($groups as $group => $values) {
            if (! array_key_exists($group, $allowed) || ! is_array($values)) {
                $unknown[] = (string) $group;

                continue;
            }

            foreach ($values as $key => $value) {
                if (! array_key_exists($key, $allowed[$group])) {
                    $unknown[] = $group.'.'.$key;
                }
            }
        }

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'settings' => ['Unsupported settings: '.implode(', ', $unknown)],
            ]);
        }

        DB::transaction(function () use ($groups, $actor) {
            foreach ($groups as $group => $values) {
                foreach ($values as $key => $value) {
                    PracticeSetting::query()->updateOrCreate(
                        ['group' => $group, 'key' => $key],
                        ['value' => $value]
                    );
                }
            }

            $this->auditLogs->record(
                'practice.settings_updated',
                null,
                ['settings' => array_map(fn (array $values) => array_keys($values), $groups)],
                actor: $actor
            );
        });

        return $this->settings();
    }
}
