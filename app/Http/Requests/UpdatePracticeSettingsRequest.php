<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePracticeSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is enforced by the route permission middleware.
    }

    public function rules(): array
    {
        return [
            'general' => ['sometimes', 'array'],
            'general.date_format' => ['sometimes', 'string', 'in:Y-m-d,d-m-Y,d.m.Y,m/d/Y'],
            'general.time_format' => ['sometimes', 'string', 'in:24h,12h'],

            'appointments' => ['sometimes', 'array'],
            'appointments.default_duration' => ['sometimes', 'integer', 'min:5', 'max:240'],
            'appointments.buffer_minutes' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'appointments.cancellation_notice_hours' => ['sometimes', 'integer', 'min:0', 'max:720'],

            'billing' => ['sometimes', 'array'],
            'billing.invoice_prefix' => ['sometimes', 'string', 'min:1', 'max:10', 'alpha_dash'],
            'billing.tax_enabled' => ['sometimes', 'boolean'],
            'billing.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'billing.payment_due_days' => ['sometimes', 'integer', 'min:0', 'max:365'],

            'notifications' => ['sometimes', 'array'],
            'notifications.appointment_reminders_enabled' => ['sometimes', 'boolean'],
            'notifications.reminder_hours_before' => ['sometimes', 'integer', 'min:1', 'max:168'],
        ];
    }
}
