<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function __construct(
        private AppointmentService $appointmentService,
        private AuditLogService $auditLogs
    ) {}

    /**
     * List appointments with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'doctor_id' => ['nullable', 'integer'],
            'patient_id' => ['nullable', 'integer'],
            'room_id' => ['nullable', 'integer'],
            'status' => [
                'nullable',
                'in:scheduled,confirmed,completed,cancelled,no_show',
            ],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Appointment::query()
            ->with(['patient', 'doctor.user', 'room', 'service'])
            ->orderBy('starts_at');

        foreach (['doctor_id', 'patient_id', 'room_id', 'status'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['from'])) {
            $query->where('starts_at', '>=', $filters['from']);
        }

        if (isset($filters['to'])) {
            $query->where('starts_at', '<=', $filters['to']);
        }

        $appointments = $query
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        $this->auditLogs->record(
            'appointment.list_accessed',
            null,
            [
                'result_count' => $appointments->count(),
                'page' => $appointments->currentPage(),
            ],
            $request
        );

        return response()->json($appointments);
    }

    /**
     * Create appointment.
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $appointment = $this->appointmentService->create(
            $request->validated()
        );

        return response()->json([
            'message' => 'Appointment created successfully.',
            'data' => $appointment,
        ], 201);
    }

    /**
     * Show appointment details.
     */
    public function show(string $uuid, Request $request): JsonResponse
    {
        $appointment = Appointment::query()
            ->with(['patient', 'doctor.user', 'room', 'service'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $this->auditLogs->record(
            'appointment.viewed',
            $appointment,
            ['source' => 'api'],
            $request
        );

        return response()->json([
            'data' => $appointment,
        ]);
    }

    /**
     * Update appointment.
     */
    public function update(
        UpdateAppointmentRequest $request,
        string $uuid
    ): JsonResponse {
        $appointment = Appointment::query()
            ->where('uuid', $uuid)
            ->firstOrFail();

        $updated = $this->appointmentService->update(
            $appointment,
            $request->validated()
        );

        return response()->json([
            'message' => 'Appointment updated successfully.',
            'data' => $updated,
        ]);
    }

    /**
     * Change appointment status.
     */
    public function changeStatus(
        Request $request,
        string $uuid
    ): JsonResponse {
        $data = $request->validate([
            'status' => [
                'required',
                'in:confirmed,completed,cancelled,no_show',
            ],
            'cancellation_reason' => [
                'nullable',
                'required_if:status,cancelled',
                'string',
                'max:1000',
            ],
        ]);

        $appointment = Appointment::query()
            ->where('uuid', $uuid)
            ->firstOrFail();

        $updated = $this->appointmentService->changeStatus(
            $appointment,
            $data['status'],
            $data['cancellation_reason'] ?? null
        );

        return response()->json([
            'message' => 'Appointment status updated successfully.',
            'data' => $updated,
        ]);
    }
}
