<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDoctorRequest;
use App\Http\Requests\StoreSpecialtyRequest;
use App\Http\Requests\SyncDoctorSpecialtiesRequest;
use App\Http\Requests\UpdateDoctorRequest;
use App\Http\Requests\UpdateSpecialtyRequest;
use App\Models\Doctor;
use App\Models\Specialty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DoctorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'specialty_id' => ['nullable', 'integer', 'exists:specialties,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $doctors = Doctor::query()
            ->with([
                'user:id,uuid,name,email,phone,status',
                'specialties:id,name,code,is_active',
                'services:id,name,code',
            ])
            ->withCount('appointments')
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['specialty_id']), fn ($q) => $q->whereHas(
                'specialties', fn ($sub) => $sub->where('specialties.id', $filters['specialty_id'])
            ))
            ->when(filled($filters['search'] ?? null), function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('professional_title', 'like', "%{$term}%")
                        ->orWhere('medical_license_number', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return response()->json($doctors);
    }

    public function store(StoreDoctorRequest $request): JsonResponse
    {
        $doctor = Doctor::create($request->validated());

        return response()->json([
            'message' => 'Doctor created successfully.',
            'data' => $doctor->load([
                'user:id,uuid,name,email,phone,status',
                'specialties:id,name,code,is_active',
                'services:id,name,code',
            ]),
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $doctor = Doctor::query()
            ->with([
                'user:id,uuid,name,email,phone,status',
                'specialties:id,name,code,is_active',
                'services:id,name,code',
            ])
            ->withCount('appointments')
            ->where('uuid', $uuid)
            ->firstOrFail();

        return response()->json(['data' => $doctor]);
    }

    public function update(UpdateDoctorRequest $request, string $uuid): JsonResponse
    {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        $doctor->update($request->validated());

        return response()->json([
            'message' => 'Doctor updated successfully.',
            'data' => $doctor->fresh()->load('user:id,uuid,name,email,phone,status', 'specialties'),
        ]);
    }

    public function updateStatus(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();

        if ($data['status'] === 'inactive') {
            $hasUpcoming = $doctor->appointments()
                ->whereIn('status', ['scheduled', 'confirmed'])
                ->where('starts_at', '>=', now())
                ->exists();

            if ($hasUpcoming) {
                throw ValidationException::withMessages([
                    'status' => 'This doctor has upcoming appointments and cannot be deactivated.',
                ]);
            }
        }

        $doctor->update(['status' => $data['status']]);

        return response()->json([
            'message' => 'Doctor status updated successfully.',
            'data' => $doctor->fresh(),
        ]);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();

        $hasUpcoming = $doctor->appointments()
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->where('starts_at', '>=', now())
            ->exists();

        if ($hasUpcoming) {
            throw ValidationException::withMessages([
                'doctor' => 'A doctor with upcoming appointments cannot be deleted. Deactivate the doctor after resolving those appointments.',
            ]);
        }

        // Soft delete preserves historical appointments, invoices and clinical records.
        $doctor->delete();

        return response()->json(['message' => 'Doctor deleted successfully.']);
    }

    public function syncSpecialties(
        SyncDoctorSpecialtiesRequest $request,
        string $uuid
    ): JsonResponse {
        $doctor = Doctor::query()->where('uuid', $uuid)->firstOrFail();
        $items = $request->validated('specialties');

        $sync = [];
        foreach ($items as $item) {
            $sync[$item['specialty_id']] = [
                'is_primary' => (bool) ($item['is_primary'] ?? false),
            ];
        }

        DB::transaction(function () use ($doctor, $sync) {
            $doctor->specialties()->sync($sync);
        });

        return response()->json([
            'message' => 'Doctor specialties updated successfully.',
            'data' => $doctor->fresh()->load('specialties'),
        ]);
    }

    public function specialties(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $specialties = Specialty::query()
            ->withCount('doctors')
            ->when(isset($filters['is_active']), fn ($q) => $q->where('is_active', $filters['is_active']))
            ->when(filled($filters['search'] ?? null), function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 30)
            ->withQueryString();

        return response()->json($specialties);
    }

    public function storeSpecialty(StoreSpecialtyRequest $request): JsonResponse
    {
        $specialty = Specialty::create($request->validated());

        return response()->json([
            'message' => 'Specialty created successfully.',
            'data' => $specialty,
        ], 201);
    }

    public function showSpecialty(int $specialty): JsonResponse
    {
        $record = Specialty::query()->with('doctors.user:id,name,email')->withCount('doctors')->findOrFail($specialty);

        return response()->json(['data' => $record]);
    }

    public function updateSpecialty(UpdateSpecialtyRequest $request, int $specialty): JsonResponse
    {
        $record = Specialty::query()->findOrFail($specialty);
        $record->update($request->validated());

        return response()->json([
            'message' => 'Specialty updated successfully.',
            'data' => $record->fresh(),
        ]);
    }

    public function updateSpecialtyStatus(Request $request, int $specialty): JsonResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $record = Specialty::query()->findOrFail($specialty);
        $record->update(['is_active' => $data['is_active']]);

        return response()->json([
            'message' => 'Specialty status updated successfully.',
            'data' => $record->fresh(),
        ]);
    }

    public function destroySpecialty(int $specialty): JsonResponse
    {
        $record = Specialty::query()->findOrFail($specialty);

        if ($record->doctors()->exists()) {
            throw ValidationException::withMessages([
                'specialty' => 'This specialty is assigned to one or more doctors. Remove those assignments before deleting it.',
            ]);
        }

        $record->delete();

        return response()->json(['message' => 'Specialty deleted successfully.']);
    }
}
