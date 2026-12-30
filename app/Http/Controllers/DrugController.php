<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDrugRequest;
use App\Http\Requests\UpdateDrugRequest;
use App\Models\Drug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrugController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:active,inactive,all'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Drug::query();

        // Preserve the existing API behavior: active drugs are returned by default.
        $status = $filters['status'] ?? 'active';
        if ($status !== 'all') {
            $query->where('is_active', $status === 'active');
        }

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('generic_name', 'like', "%{$search}%")
                    ->orWhere('brand_name', 'like', "%{$search}%")
                    ->orWhere('strength', 'like', "%{$search}%")
                    ->orWhere('dosage_form', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%");
            });
        }

        $drugs = $query->orderBy('generic_name')
            ->orderBy('brand_name')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return response()->json($drugs);
    }

    public function store(StoreDrugRequest $request): JsonResponse
    {
        $drug = Drug::create($request->validated());

        return response()->json([
            'message' => 'Drug created successfully.',
            'data' => $drug,
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $drug = Drug::query()->where('uuid', $uuid)->firstOrFail();

        return response()->json(['data' => $drug]);
    }

    public function update(UpdateDrugRequest $request, string $uuid): JsonResponse
    {
        $drug = Drug::query()->where('uuid', $uuid)->firstOrFail();
        $drug->update($request->validated());

        return response()->json([
            'message' => 'Drug updated successfully.',
            'data' => $drug->fresh(),
        ]);
    }

    public function updateStatus(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $drug = Drug::query()->where('uuid', $uuid)->firstOrFail();
        $drug->update(['is_active' => $data['is_active']]);

        return response()->json([
            'message' => 'Drug status updated successfully.',
            'data' => $drug->fresh(),
        ]);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $drug = Drug::query()->where('uuid', $uuid)->firstOrFail();
        $drug->delete(); // Soft delete; historical prescription snapshots remain intact.

        return response()->json([
            'message' => 'Drug deleted successfully.',
        ]);
    }
}
