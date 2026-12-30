<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreDoctorScheduleExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'exception_date' => ['required', 'date_format:Y-m-d'],
            'is_closed' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'required_if:is_closed,false', 'date_format:H:i'],
            'ends_at' => ['nullable', 'required_if:is_closed,false', 'date_format:H:i', 'after:starts_at'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $closed = filter_var($this->input('is_closed'), FILTER_VALIDATE_BOOLEAN);
            if ($closed && ($this->filled('starts_at') || $this->filled('ends_at'))) {
                $validator->errors()->add('starts_at', 'A full-day closure cannot include working-hour times.');
            }
            if (! $closed && (! $this->filled('starts_at') || ! $this->filled('ends_at'))) {
                $validator->errors()->add('starts_at', 'An open exception requires both starts_at and ends_at.');
            }
        });
    }
}
