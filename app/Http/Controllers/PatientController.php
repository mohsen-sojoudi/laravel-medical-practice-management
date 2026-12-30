<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Models\Patient;
use App\Services\AuditLogService;
use App\Services\PatientRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    public function __construct(
        private PatientRegistrationService $registrationService,
        private AuditLogService $auditLogs
    ) {}

    /**
     * Display a paginated list of patients.
     */
    public function index(Request $request): JsonResponse
    {
        $patients = Patient::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('medical_record_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $this->auditLogs->record(
            'patient.list_accessed',
            null,
            [
                'page' => $patients->currentPage(),
                'per_page' => $patients->perPage(),
                'result_count' => $patients->count(),
                'search_used' => $request->filled('search'),
            ],
            $request
        );

        return response()->json($patients);
    }

    /**
     * Store a newly registered patient.
     */
    public function store(StorePatientRequest $request): JsonResponse
    {
        $patient = DB::transaction(function () use ($request) {
            $patient = $this->registrationService->register(
                $request->validated()
            );

            $this->auditLogs->record(
                'patient.created',
                $patient,
                ['source' => 'api'],
                $request
            );

            return $patient;
        });

        return response()->json([
            'message' => 'Patient registered successfully.',
            'data' => $patient,
        ], 201);
    }

    /**
     * Display a specific patient.
     */
    public function show(string $uuid, Request $request): JsonResponse
    {
        $patient = Patient::query()
            ->where('uuid', $uuid)
            ->with(['contacts', 'emergencyContacts'])
            ->firstOrFail();

        $this->auditLogs->record(
            'patient.viewed',
            $patient,
            ['source' => 'api'],
            $request
        );

        return response()->json([
            'data' => $patient,
        ]);
    }

    /**
     * Update patient information.
     */
    public function update(
        UpdatePatientRequest $request,
        string $uuid
    ): JsonResponse {
        $patient = DB::transaction(function () use ($request, $uuid) {
            $patient = Patient::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            $patient->fill($request->validated());

            $changedFields = array_keys($patient->getDirty());

            if (! empty($changedFields)) {
                $patient->save();

                $this->auditLogs->record(
                    'patient.updated',
                    $patient,
                    [
                        'changed_fields' => $changedFields,
                        'source' => 'api',
                    ],
                    $request
                );
            }

            return $patient->fresh(['contacts', 'emergencyContacts']);
        });

        return response()->json([
            'message' => 'Patient updated successfully.',
            'data' => $patient,
        ]);
    }

    /**
     * Soft delete a patient.
     */
    public function destroy(
        string $uuid,
        Request $request
    ): JsonResponse {
        DB::transaction(function () use ($uuid, $request) {
            $patient = Patient::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            $this->auditLogs->record(
                'patient.deleted',
                $patient,
                ['source' => 'api'],
                $request
            );

            $patient->delete();
        });

        return response()->json([
            'message' => 'Patient deleted successfully.',
        ]);
    }
}
