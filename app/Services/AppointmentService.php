<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    private const ACTIVE_STATUSES = [
        'scheduled',
        'confirmed',
    ];

    public function create(array $data): Appointment
    {
        return DB::transaction(function () use ($data) {

            $this->lockResources(
                (int) $data['doctor_id'],
                (int) $data['room_id'],
                (int) $data['patient_id']
            );

            $this->validateResources($data);
            $this->ensureAvailable($data);

            $service = Service::query()->findOrFail($data['service_id']);
            $doctor = Doctor::query()->findOrFail($data['doctor_id']);

            $data = array_merge(
                $data,
                $this->pricingSnapshot($service, $doctor)
            );

            app(DoctorScheduleService::class)->assertAppointmentWithinSchedule(
                (int) $data['doctor_id'],
                (string) $data['starts_at'],
                (string) $data['ends_at']
            );

            $data['status'] = 'scheduled';
            $data['created_by'] = Auth::id();

            $appointment = Appointment::create($data);

            app(AuditLogService::class)->record(
                'appointment.created',
                $appointment,
                ['source' => 'api']
            );

            return $appointment->load([
                'patient',
                'doctor.user',
                'room',
                'service',
            ]);
        }, 5);
    }

    public function update(
        Appointment $appointment,
        array $data
    ): Appointment {
        return DB::transaction(function () use ($appointment, $data) {

            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($appointment->status, self::ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only scheduled or confirmed appointments can be edited.',
                ]);
            }

            $merged = array_merge(
                $appointment->only([
                    'patient_id',
                    'doctor_id',
                    'room_id',
                    'service_id',
                    'starts_at',
                    'ends_at',
                ]),
                $data
            );

            if (
                strtotime((string) $merged['ends_at']) <=
                strtotime((string) $merged['starts_at'])
            ) {
                throw ValidationException::withMessages([
                    'ends_at' => 'The appointment end time must be after its start time.',
                ]);
            }

            app(DoctorScheduleService::class)->assertAppointmentWithinSchedule(
                (int) $merged['doctor_id'],
                (string) $merged['starts_at'],
                (string) $merged['ends_at']
            );

            $this->lockResources(
                (int) $merged['doctor_id'],
                (int) $merged['room_id'],
                (int) $merged['patient_id']
            );

            $this->validateResources($merged);
            $this->ensureAvailable($merged, $appointment->id);

            $pricingChanged =
                (int) $merged['doctor_id'] !== (int) $appointment->doctor_id ||
                (int) $merged['service_id'] !== (int) $appointment->service_id;

            $appointment->fill($data);

            if ($pricingChanged) {
                $service = Service::query()->findOrFail($merged['service_id']);
                $doctor = Doctor::query()->findOrFail($merged['doctor_id']);

                $appointment->fill(
                    $this->pricingSnapshot($service, $doctor)
                );
            }

            $changedFields = array_keys($appointment->getDirty());

            if ($changedFields !== []) {
                $appointment->save();

                app(AuditLogService::class)->record(
                    'appointment.updated',
                    $appointment,
                    [
                        'changed_fields' => $changedFields,
                        'source' => 'api',
                    ]
                );
            }

            return $appointment->fresh([
                'patient',
                'doctor.user',
                'room',
                'service',
            ]);
        }, 5);
    }

    public function changeStatus(
        Appointment $appointment,
        string $status,
        ?string $reason = null
    ): Appointment {
        return DB::transaction(function () use (
            $appointment,
            $status,
            $reason
        ) {

            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $allowedTransitions = [
                'scheduled' => ['confirmed', 'cancelled'],
                'confirmed' => ['completed', 'cancelled', 'no_show'],
            ];

            if (! in_array(
                $status,
                $allowedTransitions[$appointment->status] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid appointment status transition.',
                ]);
            }

            $appointment->status = $status;

            if ($status === 'cancelled') {
                $appointment->cancellation_reason = $reason;
            }

            $appointment->save();

            app(AuditLogService::class)->record(
                'appointment.status_changed',
                $appointment,
                [
                    'status' => $status,
                    'reason_provided' => filled($reason),
                ]
            );

            return $appointment->fresh([
                'patient',
                'doctor.user',
                'room',
                'service',
            ]);
        }, 5);
    }

    private function pricingSnapshot(
        Service $service,
        Doctor $doctor
    ): array {
        $doctorService = DB::table('doctor_services')
            ->where('doctor_id', $doctor->id)
            ->where('service_id', $service->id)
            ->where('is_active', true)
            ->first();

        if (! $doctorService) {
            throw ValidationException::withMessages([
                'service_id' => 'The selected doctor does not provide this service.',
            ]);
        }

        return [
            'service_name_snapshot' => $service->name,
            'service_code_snapshot' => $service->code,
            'service_price' => $doctorService->price
                ?? $service->default_price,
            'service_duration' => $doctorService->duration
                ?? $service->default_duration,
            'currency' => $service->currency,
        ];
    }

    private function lockResources(
        int $doctorId,
        int $roomId,
        int $patientId
    ): void {
        Doctor::query()
            ->whereKey($doctorId)
            ->lockForUpdate()
            ->firstOrFail();

        Room::query()
            ->whereKey($roomId)
            ->lockForUpdate()
            ->firstOrFail();

        Patient::query()
            ->whereKey($patientId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function validateResources(array $data): void
    {
        Patient::query()->findOrFail($data['patient_id']);

        $doctor = Doctor::query()->findOrFail($data['doctor_id']);
        $room = Room::query()->findOrFail($data['room_id']);
        $service = Service::query()->findOrFail($data['service_id']);

        if ($doctor->status !== 'active') {
            throw ValidationException::withMessages([
                'doctor_id' => 'The selected doctor is not active.',
            ]);
        }

        if ($room->status !== 'active') {
            throw ValidationException::withMessages([
                'room_id' => 'The selected room is not active.',
            ]);
        }

        if ($service->status !== 'active') {
            throw ValidationException::withMessages([
                'service_id' => 'The selected service is not active.',
            ]);
        }

        $doctorProvidesService = DB::table('doctor_services')
            ->where('doctor_id', $doctor->id)
            ->where('service_id', $service->id)
            ->where('is_active', true)
            ->exists();

        if (! $doctorProvidesService) {
            throw ValidationException::withMessages([
                'service_id' => 'The selected doctor does not provide this service.',
            ]);
        }
    }

    private function ensureAvailable(
        array $data,
        ?int $ignoreAppointmentId = null
    ): void {
        $query = Appointment::query()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('starts_at', '<', $data['ends_at'])
            ->where('ends_at', '>', $data['starts_at'])
            ->where(function ($query) use ($data) {
                $query->where('doctor_id', $data['doctor_id'])
                    ->orWhere('room_id', $data['room_id'])
                    ->orWhere('patient_id', $data['patient_id']);
            });

        if ($ignoreAppointmentId !== null) {
            $query->where('id', '!=', $ignoreAppointmentId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'starts_at' => 'The selected doctor, room, or patient already has an appointment during this time.',
            ]);
        }
    }
}
