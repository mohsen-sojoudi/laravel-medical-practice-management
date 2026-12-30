<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClinicalVitalSignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'temperature' => ['nullable', 'numeric', 'between:25,45'],
            'heart_rate' => ['nullable', 'integer', 'between:1,300'],
            'respiratory_rate' => ['nullable', 'integer', 'between:1,100'],
            'systolic_bp' => ['nullable', 'integer', 'between:1,300'],
            'diastolic_bp' => ['nullable', 'integer', 'between:1,200'],
            'oxygen_saturation' => ['nullable', 'numeric', 'between:0,100'],
            'height_cm' => ['nullable', 'numeric', 'between:20,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:0.1,500'],
            'notes' => ['nullable', 'string'],
            'recorded_at' => ['nullable', 'date'],
        ];
    }
}
