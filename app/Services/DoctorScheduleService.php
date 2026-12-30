<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\DoctorScheduleException;
use App\Models\DoctorWorkingHour;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorScheduleService
{
    public function intervalsForDate(Doctor $doctor, string $date): array
    {
        $exceptions = DoctorScheduleException::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('exception_date', $date)
            ->orderBy('starts_at')
            ->get();

        if ($exceptions->isNotEmpty()) {
            if ($exceptions->contains(fn ($item) => $item->is_closed)) {
                return [];
            }

            return $exceptions->map(fn ($item) => [
                'starts_at' => substr((string) $item->starts_at, 0, 5),
                'ends_at' => substr((string) $item->ends_at, 0, 5),
            ])->all();
        }

        $day = Carbon::parse($date)->dayOfWeek;

        return DoctorWorkingHour::query()
            ->where('doctor_id', $doctor->id)
            ->where('day_of_week', $day)
            ->orderBy('starts_at')
            ->get()
            ->map(fn ($item) => [
                'starts_at' => substr((string) $item->starts_at, 0, 5),
                'ends_at' => substr((string) $item->ends_at, 0, 5),
            ])->all();
    }

    public function assertAppointmentWithinSchedule(int $doctorId, string $startsAt, string $endsAt): void
    {
        $doctor = Doctor::query()->findOrFail($doctorId);
        $start = Carbon::parse($startsAt);
        $end = Carbon::parse($endsAt);

        if (! $start->isSameDay($end)) {
            throw ValidationException::withMessages([
                'starts_at' => 'An appointment must start and end on the same calendar day.',
            ]);
        }

        $intervals = $this->intervalsForDate($doctor, $start->toDateString());
        if ($intervals === []) {
            throw ValidationException::withMessages([
                'starts_at' => 'No working hours are configured for this doctor on the selected date.',
            ]);
        }

        $fits = collect($intervals)->contains(function ($interval) use ($start, $end) {
            $rangeStart = Carbon::parse($start->toDateString().' '.$interval['starts_at']);
            $rangeEnd = Carbon::parse($start->toDateString().' '.$interval['ends_at']);

            return $start->greaterThanOrEqualTo($rangeStart) && $end->lessThanOrEqualTo($rangeEnd);
        });

        if (! $fits) {
            throw ValidationException::withMessages([
                'starts_at' => 'The appointment must fit entirely within one of the doctor working-hour intervals.',
            ]);
        }
    }

    public function availability(Doctor $doctor, string $date, int $serviceId): array
    {
        $service = Service::query()->findOrFail($serviceId);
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

        $duration = (int) ($doctorService->duration ?? $service->default_duration);
        if ($duration < 1) {
            throw ValidationException::withMessages([
                'service_id' => 'A valid service duration is not configured.',
            ]);
        }

        $appointments = DB::table('appointments')
            ->where('doctor_id', $doctor->id)
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->whereNull('deleted_at')
            ->whereDate('starts_at', $date)
            ->get(['starts_at', 'ends_at']);

        $slots = [];
        foreach ($this->intervalsForDate($doctor, $date) as $interval) {
            $cursor = Carbon::parse($date.' '.$interval['starts_at']);
            $rangeEnd = Carbon::parse($date.' '.$interval['ends_at']);
            while ($cursor->copy()->addMinutes($duration)->lessThanOrEqualTo($rangeEnd)) {
                $slotStart = $cursor->copy();
                $slotEnd = $cursor->copy()->addMinutes($duration);
                $busy = $appointments->contains(function ($appointment) use ($slotStart, $slotEnd) {
                    return Carbon::parse($appointment->starts_at)->lessThan($slotEnd)
                        && Carbon::parse($appointment->ends_at)->greaterThan($slotStart);
                });
                if (! $busy) {
                    $slots[] = [
                        'starts_at' => $slotStart->toDateTimeString(),
                        'ends_at' => $slotEnd->toDateTimeString(),
                        'duration' => $duration,
                    ];
                }
                $cursor->addMinutes($duration);
            }
        }

        return $slots;
    }
}
