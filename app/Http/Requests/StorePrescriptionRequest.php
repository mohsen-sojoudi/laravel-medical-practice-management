<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clinical_encounter_id' => [
                'required',
                'integer',
                'exists:clinical_encounters,id',
            ],

            'notes' => ['nullable', 'string', 'max:5000'],

            'items' => ['required', 'array', 'min:1', 'max:50'],

            'items.*.drug_id' => [
                'nullable',
                'integer',
                'exists:drugs,id',
            ],

            'items.*.generic_name' => [
                'required_without:items.*.drug_id',
                'nullable',
                'string',
                'max:255',
            ],

            'items.*.brand_name' => ['nullable', 'string', 'max:255'],
            'items.*.strength' => ['nullable', 'string', 'max:100'],
            'items.*.dosage_form' => ['nullable', 'string', 'max:100'],
            'items.*.dose' => ['nullable', 'string', 'max:100'],
            'items.*.dose_unit' => ['nullable', 'string', 'max:50'],
            'items.*.route' => ['nullable', 'string', 'max:100'],
            'items.*.frequency' => ['nullable', 'string', 'max:150'],

            'items.*.duration_value' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:10000',
            ],

            'items.*.duration_unit' => [
                'nullable',
                Rule::in(['hour', 'day', 'week', 'month']),
            ],

            'items.*.quantity' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:100000',
            ],

            'items.*.quantity_unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.refills' => [
                'nullable',
                'integer',
                'between:0,12',
            ],

            'items.*.instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
