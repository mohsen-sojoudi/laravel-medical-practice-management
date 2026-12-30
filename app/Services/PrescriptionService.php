<?php

namespace App\Services;

use App\Models\ClinicalEncounter;
use App\Models\Drug;
use App\Models\Prescription;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionService
{
    public function create(array $data): Prescription
    {
        return DB::transaction(function () use ($data) {

            $encounter = ClinicalEncounter::query()
                ->lockForUpdate()
                ->findOrFail($data['clinical_encounter_id']);

            if ($encounter->status !== 'open') {
                throw ValidationException::withMessages([
                    'clinical_encounter_id' => 'The encounter is not open.',
                ]);
            }

            $prescription = Prescription::create([
                'clinical_encounter_id' => $encounter->id,
                'patient_id' => $encounter->patient_id,
                'doctor_id' => $encounter->doctor_id,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $index => $item) {
                $drug = null;

                if (! empty($item['drug_id'])) {
                    $drug = Drug::query()
                        ->where('is_active', true)
                        ->findOrFail($item['drug_id']);
                }

                $prescription->items()->create([
                    'drug_id' => $drug?->id,
                    'generic_name' => $item['generic_name']
                        ?? $drug?->generic_name,
                    'brand_name' => $item['brand_name']
                        ?? $drug?->brand_name,
                    'strength' => $item['strength']
                        ?? $drug?->strength,
                    'dosage_form' => $item['dosage_form']
                        ?? $drug?->dosage_form,
                    'dose' => $item['dose'] ?? null,
                    'dose_unit' => $item['dose_unit'] ?? null,
                    'route' => $item['route'] ?? $drug?->route,
                    'frequency' => $item['frequency'] ?? null,
                    'duration_value' => $item['duration_value'] ?? null,
                    'duration_unit' => $item['duration_unit'] ?? null,
                    'quantity' => $item['quantity'] ?? null,
                    'quantity_unit' => $item['quantity_unit'] ?? null,
                    'refills' => $item['refills'] ?? 0,
                    'instructions' => $item['instructions'] ?? null,
                    'sort_order' => $index,
                ]);
            }

            app(AuditLogService::class)->record(
                'prescription.created',
                $prescription,
                [
                    'clinical_encounter_id' => $encounter->id,
                    'item_count' => count($data['items']),
                ]
            );

            return $prescription->load('items');
        }, 5);
    }

    public function issue(Prescription $prescription): Prescription
    {
        return DB::transaction(function () use ($prescription) {

            $prescription = Prescription::query()
                ->lockForUpdate()
                ->findOrFail($prescription->id);

            if ($prescription->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft prescriptions can be issued.',
                ]);
            }

            if (! $prescription->items()->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'A prescription must contain at least one item.',
                ]);
            }

            $prescription->update([
                'status' => 'issued',
                'issued_at' => now(),
            ]);

            app(AuditLogService::class)->record(
                'prescription.issued',
                $prescription,
                ['item_count' => $prescription->items()->count()]
            );

            return $prescription->load(['items', 'patient', 'doctor']);
        }, 5);
    }

    public function cancel(
        Prescription $prescription,
        string $reason
    ): Prescription {
        return DB::transaction(function () use ($prescription, $reason) {

            $prescription = Prescription::query()
                ->lockForUpdate()
                ->findOrFail($prescription->id);

            if (! in_array($prescription->status, ['draft', 'issued'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This prescription cannot be cancelled.',
                ]);
            }

            $prescription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            app(AuditLogService::class)->record(
                'prescription.cancelled',
                $prescription,
                ['reason' => $reason]
            );

            return $prescription;
        }, 5);
    }

    public function ensureDraft(Prescription $prescription): void
    {
        if ($prescription->status !== 'draft') {
            throw ValidationException::withMessages([
                'prescription' => 'Only draft prescriptions can be modified.',
            ]);
        }
    }
}
