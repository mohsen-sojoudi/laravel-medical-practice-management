<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:doctors,user_id'],
            'professional_title' => ['nullable', 'string', 'max:100'],
            'medical_license_number' => ['nullable', 'string', 'max:100', 'unique:doctors,medical_license_number'],
            'bio' => ['nullable', 'string'],
            'signature_path' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ];
    }
}
