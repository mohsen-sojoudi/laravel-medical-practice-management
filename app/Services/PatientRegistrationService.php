<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\DB;

class PatientRegistrationService
{
    public function __construct(
        private DocumentNumberService $documentNumberService
    ) {}

    public function register(array $attributes): Patient
    {
        return DB::transaction(function () use ($attributes) {

            // Prevent external assignment of system-generated fields
            unset(
                $attributes['id'],
                $attributes['uuid'],
                $attributes['medical_record_number']
            );

            // Generate the medical record number
            $attributes['medical_record_number'] =
                $this->documentNumberService->generate('patient');

            // Create the patient
            return Patient::create($attributes);

        }, 5);
    }
}
