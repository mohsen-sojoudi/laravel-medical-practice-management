<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePriceHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceManagementService
{
    public function createCategory(array $data): ServiceCategory
    {
        return ServiceCategory::create($data);
    }

    public function createService(array $data): Service
    {
        return DB::transaction(function () use ($data) {
            $service = Service::create($data);

            ServicePriceHistory::create([
                'service_id' => $service->id,
                'doctor_id' => null,
                'old_price' => null,
                'new_price' => $service->default_price,
                'old_duration' => null,
                'new_duration' => $service->default_duration,
                'currency' => $service->currency,
                'effective_at' => now(),
                'changed_by' => Auth::id(),
                'notes' => 'Initial service pricing.',
            ]);

            return $service->load('category');
        }, 5);
    }

    public function updateBasePricing(
        Service $service,
        array $data
    ): Service {
        return DB::transaction(function () use ($service, $data) {
            $service = Service::query()
                ->whereKey($service->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldPrice = $service->default_price;
            $oldDuration = $service->default_duration;

            $newPrice = $data['price'];
            $newDuration = $data['duration'];
            $newCurrency = $data['currency'] ?? $service->currency;

            $changed = (float) $oldPrice !== (float) $newPrice
                || (int) $oldDuration !== (int) $newDuration
                || $service->currency !== $newCurrency;

            if (! $changed) {
                return $service->fresh('category');
            }

            $service->default_price = $newPrice;
            $service->default_duration = $newDuration;
            $service->currency = $newCurrency;
            $service->save();

            ServicePriceHistory::create([
                'service_id' => $service->id,
                'doctor_id' => null,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'old_duration' => $oldDuration,
                'new_duration' => $newDuration,
                'currency' => $newCurrency,
                'effective_at' => $data['effective_from'] ?? now(),
                'changed_by' => Auth::id(),
                'notes' => 'Base service pricing updated.',
            ]);

            return $service->fresh('category');
        }, 5);
    }

    public function assignDoctor(
        Service $service,
        Doctor $doctor,
        array $data
    ): void {
        DB::transaction(function () use ($service, $doctor, $data) {
            $service = Service::query()
                ->whereKey($service->id)
                ->lockForUpdate()
                ->firstOrFail();

            $doctor = Doctor::query()
                ->whereKey($doctor->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($service->status !== 'active') {
                throw ValidationException::withMessages([
                    'service_id' => 'The service is not active.',
                ]);
            }

            if ($doctor->status !== 'active') {
                throw ValidationException::withMessages([
                    'doctor_id' => 'The doctor is not active.',
                ]);
            }

            $existing = DB::table('doctor_services')
                ->where('doctor_id', $doctor->id)
                ->where('service_id', $service->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'doctor_id' => 'This service is already assigned to the selected doctor. Use the pricing update endpoint.',
                ]);
            }

            $price = $data['price'] ?? null;
            $duration = $data['duration'] ?? null;
            $isActive = $data['is_active'] ?? true;

            DB::table('doctor_services')->insert([
                'doctor_id' => $doctor->id,
                'service_id' => $service->id,
                'price' => $price,
                'duration' => $duration,
                'is_active' => $isActive,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($price !== null || $duration !== null) {
                ServicePriceHistory::create([
                    'service_id' => $service->id,
                    'doctor_id' => $doctor->id,
                    'old_price' => $service->default_price,
                    'new_price' => $price ?? $service->default_price,
                    'old_duration' => $service->default_duration,
                    'new_duration' => $duration ?? $service->default_duration,
                    'currency' => $service->currency,
                    'effective_at' => $data['effective_from'] ?? now(),
                    'changed_by' => Auth::id(),
                    'notes' => 'Doctor-specific pricing initialized.',
                ]);
            }
        }, 5);
    }

    public function updateDoctorPricing(
        Service $service,
        Doctor $doctor,
        array $data
    ): void {
        DB::transaction(function () use ($service, $doctor, $data) {
            $service = Service::query()
                ->whereKey($service->id)
                ->lockForUpdate()
                ->firstOrFail();

            $doctor = Doctor::query()
                ->whereKey($doctor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $pivot = DB::table('doctor_services')
                ->where('doctor_id', $doctor->id)
                ->where('service_id', $service->id)
                ->lockForUpdate()
                ->first();

            if (! $pivot) {
                throw ValidationException::withMessages([
                    'doctor_id' => 'This service is not assigned to the selected doctor.',
                ]);
            }

            $oldPrice = $pivot->price ?? $service->default_price;
            $oldDuration = $pivot->duration ?? $service->default_duration;

            $newPivotPrice = array_key_exists('price', $data)
                ? $data['price']
                : $pivot->price;

            $newPivotDuration = array_key_exists('duration', $data)
                ? $data['duration']
                : $pivot->duration;

            $newPrice = $newPivotPrice ?? $service->default_price;
            $newDuration = $newPivotDuration ?? $service->default_duration;

            $newActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : (bool) $pivot->is_active;

            $pricingChanged =
                (float) $oldPrice !== (float) $newPrice
                || (int) $oldDuration !== (int) $newDuration;

            DB::table('doctor_services')
                ->where('doctor_id', $doctor->id)
                ->where('service_id', $service->id)
                ->update([
                    'price' => $newPivotPrice,
                    'duration' => $newPivotDuration,
                    'is_active' => $newActive,
                    'updated_at' => now(),
                ]);

            if ($pricingChanged) {
                ServicePriceHistory::create([
                    'service_id' => $service->id,
                    'doctor_id' => $doctor->id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'old_duration' => $oldDuration,
                    'new_duration' => $newDuration,
                    'currency' => $service->currency,
                    'effective_at' => $data['effective_from'] ?? now(),
                    'changed_by' => Auth::id(),
                    'notes' => 'Doctor-specific pricing updated.',
                ]);
            }
        }, 5);
    }

    public function getPriceHistory(
        Service $service,
        ?int $doctorId = null
    ) {
        return ServicePriceHistory::query()
            ->where('service_id', $service->id)
            ->when(
                $doctorId !== null,
                fn ($query) => $query->where('doctor_id', $doctorId),
                fn ($query) => $query->whereNull('doctor_id')
            )
            ->with(['doctor.user', 'changer'])
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->paginate(30);
    }
}
