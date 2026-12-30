<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Service;
use App\Models\ServicePriceHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicePricingService
{
    public function updateBasePrice(
        Service $service,
        array $data
    ): Service {
        return DB::transaction(function () use ($service, $data) {

            $service = Service::query()
                ->lockForUpdate()
                ->findOrFail($service->id);

            $oldPrice = $service->default_price;
            $oldDuration = $service->default_duration;

            $newPrice = $data['default_price'];
            $newDuration = $data['default_duration'];

            if (
                (float) $oldPrice !== (float) $newPrice ||
                (int) $oldDuration !== (int) $newDuration
            ) {
                ServicePriceHistory::create([
                    'service_id' => $service->id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'old_duration' => $oldDuration,
                    'new_duration' => $newDuration,
                    'currency' => $service->currency,
                    'effective_at' => $data['effective_at'] ?? now(),
                    'changed_by' => Auth::id(),
                    'notes' => $data['notes'] ?? null,
                ]);
            }

            $service->update([
                'default_price' => $newPrice,
                'default_duration' => $newDuration,
            ]);

            app(AuditLogService::class)->record(
                'service.base_price_updated',
                $service,
                [
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'old_duration' => $oldDuration,
                    'new_duration' => $newDuration,
                ]
            );

            return $service;
        }, 5);
    }

    public function updateDoctorPrice(
        Service $service,
        Doctor $doctor,
        array $data
    ): ServicePriceHistory {
        return DB::transaction(function () use ($service, $doctor, $data) {

            $service = Service::query()
                ->lockForUpdate()
                ->findOrFail($service->id);

            $doctor = Doctor::query()
                ->lockForUpdate()
                ->findOrFail($doctor->id);

            $pivot = DB::table('doctor_services')
                ->where('doctor_id', $doctor->id)
                ->where('service_id', $service->id)
                ->lockForUpdate()
                ->first();

            if (! $pivot) {
                throw ValidationException::withMessages([
                    'service_id' => 'This service is not assigned to the doctor.',
                ]);
            }

            $oldPrice = $pivot->price;
            $oldDuration = $pivot->duration;

            $newPrice = $data['price'];
            $newDuration = $data['duration'];

            $history = ServicePriceHistory::create([
                'service_id' => $service->id,
                'doctor_id' => $doctor->id,
                'old_price' => $oldPrice ?? $service->default_price,
                'new_price' => $newPrice ?? $service->default_price,
                'old_duration' => $oldDuration ?? $service->default_duration,
                'new_duration' => $newDuration ?? $service->default_duration,
                'currency' => $service->currency,
                'effective_at' => $data['effective_at'] ?? now(),
                'changed_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            DB::table('doctor_services')
                ->where('doctor_id', $doctor->id)
                ->where('service_id', $service->id)
                ->update([
                    'price' => $newPrice,
                    'duration' => $newDuration,
                    'is_active' => $data['is_active'] ?? $pivot->is_active,
                    'updated_at' => now(),
                ]);

            app(AuditLogService::class)->record(
                'service.doctor_price_updated',
                $service,
                [
                    'doctor_id' => $doctor->id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                ]
            );

            return $history;
        }, 5);
    }

    public function assignDoctor(
        Service $service,
        Doctor $doctor,
        array $data = []
    ): void {
        DB::transaction(function () use ($service, $doctor, $data) {

            $service = Service::query()
                ->lockForUpdate()
                ->findOrFail($service->id);

            $doctor = Doctor::query()
                ->lockForUpdate()
                ->findOrFail($doctor->id);

            $exists = DB::table('doctor_services')
                ->where('doctor_id', $doctor->id)
                ->where('service_id', $service->id)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'service_id' => 'This service is already assigned to the doctor.',
                ]);
            }

            DB::table('doctor_services')->insert([
                'doctor_id' => $doctor->id,
                'service_id' => $service->id,
                'price' => $data['price'] ?? null,
                'duration' => $data['duration'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(AuditLogService::class)->record(
                'service.assigned_to_doctor',
                $service,
                ['doctor_id' => $doctor->id]
            );
        }, 5);
    }
}
