<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClinicalDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:30'],
            'code_system' => ['nullable', 'string', 'max:30'],
            'description' => ['required', 'string', 'max:500'],
            'diagnosis_type' => [
                'required',
                Rule::in(['primary', 'secondary']),
            ],
            'is_confirmed' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
