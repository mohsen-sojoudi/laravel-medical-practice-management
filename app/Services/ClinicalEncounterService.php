<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicalEncounter;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalEncounterService
{
    public function create(array $data): ClinicalEncounter
    {
        return DB::transaction(function () use ($data) {

            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($data['patient_id']);

            $doctor = Doctor::query()
                ->lockForUpdate()
                ->findOrFail($data['doctor_id']);

            if ($doctor->status !== 'active') {
                throw ValidationException::withMessages([
                    'doctor_id' => 'The selected doctor is inactive.',
                ]);
            }

            $appointment = null;

            if (! empty($data['appointment_id'])) {
                $appointment = Appointment::query()
                    ->lockForUpdate()
                    ->findOrFail($data['appointment_id']);

                if (
                    $appointment->patient_id !== $patient->id ||
                    $appointment->doctor_id !== $doctor->id
                ) {
                    throw ValidationException::withMessages([
                        'appointment_id' => 'Appointment does not match the selected patient and doctor.',
                    ]);
                }

                if ($appointment->status === 'cancelled') {
                    throw ValidationException::withMessages([
                        'appointment_id' => 'A cancelled appointment cannot be used.',
                    ]);
                }

                if (ClinicalEncounter::where('appointment_id', $appointment->id)->exists()) {
                    throw ValidationException::withMessages([
                        'appointment_id' => 'An encounter already exists for this appointment.',
                    ]);
                }
            }

            $encounter = ClinicalEncounter::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'appointment_id' => $appointment?->id,
                'started_at' => $data['started_at'] ?? now(),
                'status' => 'open',
                'summary' => $data['summary'] ?? null,
                'created_by' => Auth::id(),
            ]);

            app(AuditLogService::class)->record(
                'clinical_encounter.created',
                $encounter,
                [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'appointment_id' => $appointment?->id,
                ]
            );

            return $encounter->load([
                'patient',
                'doctor',
                'appointment',
            ]);
        }, 5);
    }

    public function saveNote(
        ClinicalEncounter $encounter,
        array $data
    ) {
        $this->ensureOpen($encounter);

        return DB::transaction(function () use ($encounter, $data) {
            $note = $encounter->note()->updateOrCreate(
                [],
                $data
            );

            app(AuditLogService::class)->record(
                'clinical_note.saved',
                $encounter,
                ['updated_fields' => array_keys($data)]
            );

            return $note;
        });
    }

    public function addVitalSign(
        ClinicalEncounter $encounter,
        array $data
    ) {
        $this->ensureOpen($encounter);

        return DB::transaction(function () use ($encounter, $data) {
            $height = $data['height_cm'] ?? null;
            $weight = $data['weight_kg'] ?? null;

            if ($height && $weight) {
                $heightInMeters = $height / 100;
                $data['bmi'] = round(
                    $weight / ($heightInMeters * $heightInMeters),
                    2
                );
            }

            $vital = $encounter->vitalSigns()->create([
                ...$data,
                'recorded_by' => Auth::id(),
                'recorded_at' => $data['recorded_at'] ?? now(),
            ]);

            app(AuditLogService::class)->record(
                'clinical_vital_sign.recorded',
                $encounter,
                ['vital_sign_id' => $vital->id]
            );

            return $vital;
        });
    }

    public function addDiagnosis(
        ClinicalEncounter $encounter,
        array $data
    ) {
        $this->ensureOpen($encounter);

        return DB::transaction(function () use ($encounter, $data) {
            $diagnosis = $encounter->diagnoses()->create([
                ...$data,
                'recorded_by' => Auth::id(),
            ]);

            app(AuditLogService::class)->record(
                'clinical_diagnosis.created',
                $encounter,
                ['diagnosis_id' => $diagnosis->id]
            );

            return $diagnosis;
        });
    }

    public function complete(ClinicalEncounter $encounter): ClinicalEncounter
    {
        return DB::transaction(function () use ($encounter) {
            $encounter = ClinicalEncounter::query()
                ->lockForUpdate()
                ->findOrFail($encounter->id);

            $this->ensureOpen($encounter);

            $encounter->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            app(AuditLogService::class)->record(
                'clinical_encounter.completed',
                $encounter
            );

            return $encounter->load([
                'patient',
                'doctor',
                'note',
                'vitalSigns',
                'diagnoses',
            ]);
        });
    }

    private function ensureOpen(ClinicalEncounter $encounter): void
    {
        if ($encounter->status !== 'open') {
            throw ValidationException::withMessages([
                'encounter' => 'This encounter is no longer editable.',
            ]);
        }
    }
}
