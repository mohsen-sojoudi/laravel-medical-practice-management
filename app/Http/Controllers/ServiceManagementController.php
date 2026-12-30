<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\ServiceManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceManagementController extends Controller
{
    public function __construct(
        private ServiceManagementService $serviceManagement
    ) {}

    public function categories(): JsonResponse
    {
        $categories = ServiceCategory::query()
            ->withCount('services')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(30);

        return response()->json($categories);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'nullable',
                'string',
                'max:30',
                'unique:service_categories,code',
            ],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ]);

        $category = $this->serviceManagement->createCategory($data);

        return response()->json([
            'message' => 'Service category created successfully.',
            'data' => $category,
        ], 201);
    }

    public function services(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $services = Service::query()
            ->with('category')
            ->withCount('doctors')
            ->when(
                isset($filters['category_id']),
                fn ($query) => $query->where('category_id', $filters['category_id'])
            )
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(
                filled($filters['search'] ?? null),
                function ($query) use ($filters) {
                    $search = $filters['search'];

                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return response()->json($services);
    }

    public function storeService(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:30', 'unique:services,code'],
            'description' => ['nullable', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'default_duration' => ['required', 'integer', 'min:1', 'max:65535'],
            'default_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'currency' => ['required', 'string', 'size:3'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $service = $this->serviceManagement->createService($data);

        return response()->json([
            'message' => 'Service created successfully.',
            'data' => $service->load('category'),
        ], 201);
    }

    public function updateBasePricing(
        Request $request,
        int $serviceId
    ): JsonResponse {
        $service = Service::query()->findOrFail($serviceId);

        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'duration' => ['required', 'integer', 'min:1', 'max:65535'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'effective_from' => ['sometimes', 'date'],
        ]);

        $updated = $this->serviceManagement->updateBasePricing(
            $service,
            $data
        );

        return response()->json([
            'message' => 'Base service pricing updated successfully.',
            'data' => $updated,
        ]);
    }

    public function assignDoctor(
        Request $request,
        int $serviceId,
        int $doctorId
    ): JsonResponse {
        $service = Service::query()->findOrFail($serviceId);
        $doctor = Doctor::query()->findOrFail($doctorId);

        $data = $request->validate([
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_from' => ['sometimes', 'date'],
        ]);

        $this->serviceManagement->assignDoctor(
            $service,
            $doctor,
            $data
        );

        return response()->json([
            'message' => 'Doctor assigned to service successfully.',
        ], 201);
    }

    public function updateDoctorPricing(
        Request $request,
        int $serviceId,
        int $doctorId
    ): JsonResponse {
        $service = Service::query()->findOrFail($serviceId);
        $doctor = Doctor::query()->findOrFail($doctorId);

        $data = $request->validate([
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'duration' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_from' => ['sometimes', 'date'],
        ]);

        $this->serviceManagement->updateDoctorPricing(
            $service,
            $doctor,
            $data
        );

        return response()->json([
            'message' => 'Doctor service pricing updated successfully.',
        ]);
    }

    public function priceHistory(
        Request $request,
        int $serviceId
    ): JsonResponse {
        $data = $request->validate([
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
        ]);

        $service = Service::query()->findOrFail($serviceId);

        $history = $this->serviceManagement->getPriceHistory(
            $service,
            $data['doctor_id'] ?? null
        );

        return response()->json($history);
    }
}
