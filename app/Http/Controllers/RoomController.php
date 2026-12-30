<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $rooms = Room::query()
            ->withCount('appointments')
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(filled($filters['search'] ?? null), function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return response()->json($rooms);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'unique:rooms,code'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $room = Room::create($data);

        return response()->json(['message' => 'Room created successfully.', 'data' => $room], 201);
    }

    public function show(Room $room): JsonResponse
    {
        return response()->json(['data' => $room->loadCount('appointments')]);
    }

    public function update(Request $request, Room $room): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($room->id)],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        if (($data['status'] ?? null) === 'inactive') {
            $hasUpcoming = $room->appointments()
                ->whereIn('status', ['scheduled', 'confirmed'])
                ->where('starts_at', '>=', now())
                ->exists();
            if ($hasUpcoming) {
                throw ValidationException::withMessages([
                    'status' => 'This room has upcoming scheduled appointments and cannot be deactivated.',
                ]);
            }
        }

        $room->update($data);

        return response()->json(['message' => 'Room updated successfully.', 'data' => $room->fresh()]);
    }

    public function destroy(Room $room): JsonResponse
    {
        if ($room->appointments()->exists()) {
            throw ValidationException::withMessages([
                'room' => 'A room with appointment history cannot be deleted. Deactivate it instead.',
            ]);
        }

        $room->delete();

        return response()->json(['message' => 'Room deleted successfully.']);
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $start = Carbon::parse($data['starts_at']);
        $end = Carbon::parse($data['ends_at']);

        $rooms = Room::query()
            ->where('status', 'active')
            ->whereDoesntHave('appointments', function ($q) use ($start, $end) {
                $q->whereIn('status', ['scheduled', 'confirmed'])
                    ->where('starts_at', '<', $end)
                    ->where('ends_at', '>', $start);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'description']);

        return response()->json(['data' => $rooms, 'count' => $rooms->count()]);
    }

    public function utilization(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $rooms = Room::query()->withCount(['appointments' => function ($q) use ($filters) {
            $q->whereIn('status', ['scheduled', 'confirmed', 'completed'])
                ->when(isset($filters['from']), fn ($sub) => $sub->where('starts_at', '>=', $filters['from']))
                ->when(isset($filters['to']), fn ($sub) => $sub->where('starts_at', '<=', $filters['to']));
        }])->orderBy('name')->get(['id', 'name', 'code', 'status']);

        return response()->json(['data' => $rooms]);
    }
}
