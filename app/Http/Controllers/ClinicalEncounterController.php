<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClinicalDiagnosisRequest;
use App\Http\Requests\StoreClinicalEncounterRequest;
use App\Http\Requests\StoreClinicalNoteRequest;
use App\Http\Requests\StoreClinicalVitalSignRequest;
use App\Models\ClinicalEncounter;
use App\Services\ClinicalEncounterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalEncounterController extends Controller
{
    public function __construct(
        private ClinicalEncounterService $service
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ClinicalEncounter::class);

        $query = ClinicalEncounter::query()
            ->with(['patient', 'doctor'])
            ->latest('started_at');

        // Doctors can only see their own encounters.
        if ($request->user()->hasRole('doctor')) {
            $doctorId = $request->user()->doctor?->id;

            $query->where('doctor_id', $doctorId);
        }

        $query->when($request->patient_id, fn ($q, $id) => $q->where('patient_id', $id)
        );

        $query->when($request->doctor_id, fn ($q, $id) => $q->where('doctor_id', $id)
        );

        $query->when($request->status, fn ($q, $status) => $q->where('status', $status)
        );

        $result = $query->paginate(
            min((int) $request->input('per_page', 15), 100)
        );

        return response()->json([
            'data' => $result->items(),
            'meta' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
            ],
        ]);
    }

    public function store(StoreClinicalEncounterRequest $request): JsonResponse
    {
        $this->authorize('create', ClinicalEncounter::class);

        $data = $request->validated();

        // Never trust doctor_id supplied by a doctor account.
        if ($request->user()->hasRole('doctor')) {
            $data['doctor_id'] = $request->user()->doctor->id;
        }

        $encounter = $this->service->create($data);

        return response()->json([
            'message' => 'Clinical encounter created.',
            'data' => $encounter,
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $encounter = ClinicalEncounter::query()
            ->where('uuid', $uuid)
            ->with([
                'patient',
                'doctor',
                'appointment',
                'note',
                'vitalSigns',
                'diagnoses',
            ])
            ->firstOrFail();

        $this->authorize('view', $encounter);

        return response()->json(['data' => $encounter]);
    }

    public function saveNote(
        StoreClinicalNoteRequest $request,
        string $uuid
    ): JsonResponse {
        $encounter = $this->findEncounter($uuid);

        $this->authorize('update', $encounter);

        $note = $this->service->saveNote(
            $encounter,
            $request->validated()
        );

        return response()->json([
            'message' => 'Clinical note saved.',
            'data' => $note,
        ]);
    }

    public function addVitalSign(
        StoreClinicalVitalSignRequest $request,
        string $uuid
    ): JsonResponse {
        $encounter = $this->findEncounter($uuid);

        $this->authorize('update', $encounter);

        $vital = $this->service->addVitalSign(
            $encounter,
            $request->validated()
        );

        return response()->json([
            'message' => 'Vital sign recorded.',
            'data' => $vital,
        ], 201);
    }

    public function addDiagnosis(
        StoreClinicalDiagnosisRequest $request,
        string $uuid
    ): JsonResponse {
        $encounter = $this->findEncounter($uuid);

        $this->authorize('update', $encounter);

        $diagnosis = $this->service->addDiagnosis(
            $encounter,
            $request->validated()
        );

        return response()->json([
            'message' => 'Diagnosis recorded.',
            'data' => $diagnosis,
        ], 201);
    }

    public function complete(string $uuid): JsonResponse
    {
        $encounter = $this->findEncounter($uuid);

        $this->authorize('update', $encounter);

        $encounter = $this->service->complete($encounter);

        return response()->json([
            'message' => 'Clinical encounter completed.',
            'data' => $encounter,
        ]);
    }

    private function findEncounter(string $uuid): ClinicalEncounter
    {
        return ClinicalEncounter::query()
            ->where('uuid', $uuid)
            ->firstOrFail();
    }
}
