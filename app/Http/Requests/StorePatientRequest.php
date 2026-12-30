<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => [
                'required',
                'string',
                'max:100',
            ],

            'last_name' => [
                'required',
                'string',
                'max:100',
            ],

            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'sex' => [
                'nullable',
                Rule::in(['male', 'female', 'other', 'unknown']),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
                'required_without:email',
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
                'required_without:phone',
            ],

            'national_id' => [
                'nullable',
                'string',
                'max:50',
            ],

            'national_id_country_code' => [
                'nullable',
                'string',
                'size:2',
            ],

            'address' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'city' => [
                'nullable',
                'string',
                'max:100',
            ],

            'postal_code' => [
                'nullable',
                'string',
                'max:20',
            ],

            'country_code' => [
                'nullable',
                'string',
                'size:2',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'phone.required_without' => 'Phone or email is required.',
            'email.required_without' => 'Email or phone is required.',
            'date_of_birth.before_or_equal' => 'Date of birth cannot be in the future.',
        ];
    }
}
