<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReplaceDoctorWorkingHoursRequest;
use App\Http\Requests\StoreDoctorScheduleExceptionRequest;
use App\Models\Doctor;
use App\Models\DoctorScheduleException;
use App\Models\DoctorWorkingHour;
use App\Services\DoctorScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorScheduleController extends Controller
{
    public function __construct(private DoctorScheduleService $schedules) {}

    public function workingHours(string $uuid): JsonResponse
    {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        $items = DoctorWorkingHour::query()->where('doctor_id', $doctor->id)
            ->orderBy('day_of_week')->orderBy('starts_at')->get();

        return response()->json(['data' => $items]);
    }

    public function replaceWorkingHours(ReplaceDoctorWorkingHoursRequest $request, string $uuid): JsonResponse
    {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        $items = $request->validated()['working_hours'];

        DB::transaction(function () use ($doctor, $items) {
            DoctorWorkingHour::query()->where('doctor_id', $doctor->id)->delete();
            foreach ($items as $item) {
                DoctorWorkingHour::create([
                    'doctor_id' => $doctor->id,
                    'day_of_week' => $item['day_of_week'],
                    'starts_at' => $item['starts_at'],
                    'ends_at' => $item['ends_at'],
                ]);
            }
        });

        return response()->json([
            'message' => 'Doctor working hours saved successfully.',
            'data' => DoctorWorkingHour::query()->where('doctor_id', $doctor->id)
                ->orderBy('day_of_week')->orderBy('starts_at')->get(),
        ]);
    }

    public function exceptions(Request $request, string $uuid): JsonResponse
    {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $query = DoctorScheduleException::query()->where('doctor_id', $doctor->id)
            ->orderBy('exception_date')->orderBy('starts_at');
        if (isset($filters['from'])) {
            $query->whereDate('exception_date', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->whereDate('exception_date', '<=', $filters['to']);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storeException(StoreDoctorScheduleExceptionRequest $request, string $uuid): JsonResponse
    {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        $data = $request->validated();
        $existing = DoctorScheduleException::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('exception_date', $data['exception_date'])->get();

        if (($data['is_closed'] && $existing->isNotEmpty()) ||
            (! $data['is_closed'] && $existing->contains(fn ($item) => $item->is_closed))) {
            return response()->json([
                'message' => 'A full-day closure cannot be combined with working intervals for the same date.',
            ], 422);
        }

        if (! $data['is_closed']) {
            foreach ($existing as $item) {
                if ($data['starts_at'] < substr((string) $item->ends_at, 0, 5) &&
                    $data['ends_at'] > substr((string) $item->starts_at, 0, 5)) {
                    return response()->json(['message' => 'Schedule exception intervals cannot overlap.'], 422);
                }
            }
        }

        $exception = DoctorScheduleException::create([
            'doctor_id' => $doctor->id,
            ...$data,
        ]);

        return response()->json(['message' => 'Schedule exception created successfully.', 'data' => $exception], 201);
    }

    public function destroyException(string $uuid, int $exception): JsonResponse
    {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        $item = DoctorScheduleException::query()
            ->where('doctor_id', $doctor->id)->whereKey($exception)->firstOrFail();
        $item->delete();

        return response()->json(['message' => 'Schedule exception deleted successfully.']);
    }

    public function availability(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ]);
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        if ($doctor->status !== 'active') {
            return response()->json(['message' => 'The selected doctor is not active.'], 422);
        }

        return response()->json([
            'data' => $this->schedules->availability($doctor, $data['date'], (int) $data['service_id']),
        ]);
    }
}
