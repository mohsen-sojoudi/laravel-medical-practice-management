<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDoctorServicePricingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price' => ['present', 'nullable', 'numeric', 'min:0', 'max:999999999999'],
            'duration' => ['present', 'nullable', 'integer', 'between:1,65535'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
