<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncDoctorSpecialtiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'specialties' => ['present', 'array'],
            'specialties.*.specialty_id' => [
                'required', 'integer', 'distinct', 'exists:specialties,id',
            ],
            'specialties.*.is_primary' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('specialties', []);
            $primaryCount = collect($items)->filter(
                fn ($item) => filter_var($item['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN)
            )->count();

            if ($primaryCount > 1) {
                $validator->errors()->add(
                    'specialties',
                    'Only one specialty may be marked as primary.'
                );
            }
        });
    }
}
