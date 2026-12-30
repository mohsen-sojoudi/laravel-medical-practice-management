<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePracticeProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is enforced by the route permission middleware.
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'legal_name' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country_code' => ['nullable', 'string', 'size:2', 'alpha'],
            'timezone' => ['required', 'timezone'],
            'default_locale' => ['required', 'string', 'in:en,fa,de'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
        ];
    }
}
