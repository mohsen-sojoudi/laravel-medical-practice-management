<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],

            'date_of_birth' => [
                'sometimes',
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'sex' => [
                'sometimes',
                'nullable',
                'in:male,female,other,unknown',
            ],

            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],

            'national_id' => ['sometimes', 'nullable', 'string', 'max:100'],
            'national_id_country_code' => ['sometimes', 'nullable', 'string', 'size:2'],

            'address' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],

            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
