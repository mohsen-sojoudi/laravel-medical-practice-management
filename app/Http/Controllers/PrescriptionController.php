<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelPrescriptionRequest;
use App\Http\Requests\PrescriptionIndexRequest;
use App\Http\Requests\StorePrescriptionRequest;
use App\Models\Prescription;
use App\Services\PrescriptionService;
use Illuminate\Http\JsonResponse;

class PrescriptionController extends Controller
{
    public function __construct(
        private PrescriptionService $service
    ) {}

    public function index(PrescriptionIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $query = Prescription::query()
            ->with(['patient', 'doctor', 'items'])
            ->latest();

        foreach ([
            'patient_id',
            'doctor_id',
            'clinical_encounter_id',
            'status',
        ] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $result = $query->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $result->items(),
            'meta' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'total' => $result->total(),
                'per_page' => $result->perPage(),
            ],
        ]);
    }

    public function store(StorePrescriptionRequest $request): JsonResponse
    {
        $prescription = $this->service->create(
            $request->validated()
        );

        return response()->json([
            'message' => 'Prescription draft created.',
            'data' => $prescription,
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $prescription = Prescription::query()
            ->where('uuid', $uuid)
            ->with([
                'patient',
                'doctor',
                'encounter',
                'items',
            ])
            ->firstOrFail();

        return response()->json(['data' => $prescription]);
    }

    public function issue(string $uuid): JsonResponse
    {
        $prescription = Prescription::query()
            ->where('uuid', $uuid)
            ->firstOrFail();

        $prescription = $this->service->issue($prescription);

        return response()->json([
            'message' => 'Prescription issued successfully.',
            'data' => $prescription,
        ]);
    }

    public function cancel(
        CancelPrescriptionRequest $request,
        string $uuid
    ): JsonResponse {
        $prescription = Prescription::query()
            ->where('uuid', $uuid)
            ->firstOrFail();

        $prescription = $this->service->cancel(
            $prescription,
            $request->validated()['reason']
        );

        return response()->json([
            'message' => 'Prescription cancelled.',
            'data' => $prescription,
        ]);
    }
}
