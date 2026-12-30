<?php

namespace App\Http\Requests;

use App\Models\Doctor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Doctor $doctor */
        $doctorId = Doctor::query()->where('uuid', $this->route('uuid'))->value('id');

        return [
            'user_id' => [
                'sometimes', 'nullable', 'integer', 'exists:users,id',
                Rule::unique('doctors', 'user_id')->ignore($doctorId),
            ],
            'professional_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'medical_license_number' => [
                'sometimes', 'nullable', 'string', 'max:100',
                Rule::unique('doctors', 'medical_license_number')->ignore($doctorId),
            ],
            'bio' => ['sometimes', 'nullable', 'string'],
            'signature_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ];
    }
}
