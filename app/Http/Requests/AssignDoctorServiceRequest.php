<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignDoctorServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'duration' => ['nullable', 'integer', 'between:1,65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
