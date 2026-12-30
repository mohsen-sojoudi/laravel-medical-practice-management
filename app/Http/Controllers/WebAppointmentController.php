<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Room;
use App\Models\Service;
use App\Services\AppointmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class WebAppointmentController extends Controller
{
    public function __construct(private AppointmentService $appointments) {}

    public function index(Request $request)
    {
        abort_unless($request->user()->can('appointments.view'), 403);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:scheduled,confirmed,completed,cancelled,no_show'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'in:10,15,20,30,50'],
        ]);

        $appointments = Appointment::query()
            ->with(['patient', 'doctor.user', 'room', 'service'])
            ->when(filled($filters['search'] ?? null), function ($q) use ($filters) {
                $term = trim($filters['search']);
                $q->where(function ($sub) use ($term) {
                    $sub->whereHas('patient', fn ($p) => $p
                        ->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('medical_record_number', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"))
                        ->orWhereHas('doctor.user', fn ($u) => $u->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('service', fn ($s) => $s->where('name', 'like', "%{$term}%"));
                });
            })
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['from']), fn ($q) => $q->where('starts_at', '>=', Carbon::parse($filters['from'])->startOfDay()))
            ->when(isset($filters['to']), fn ($q) => $q->where('starts_at', '<=', Carbon::parse($filters['to'])->endOfDay()))
            ->orderByDesc('starts_at')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return view('appointments.index', compact('appointments', 'filters'));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->can('appointments.create'), 403);

        return view('appointments.create', $this->formData());
    }

    public function store(StoreAppointmentRequest $request)
    {
        abort_unless($request->user()->can('appointments.create'), 403);
        $appointment = $this->appointments->create($request->validated());

        return redirect()->route('appointments.show', $appointment->uuid)
            ->with('success', __('ui.appointment_created'));
    }

    public function show(Request $request, string $uuid)
    {
        abort_unless($request->user()->can('appointments.view'), 403);
        $appointment = Appointment::with(['patient', 'doctor.user', 'room', 'service'])
            ->where('uuid', $uuid)->firstOrFail();

        return view('appointments.show', compact('appointment'));
    }

    public function edit(Request $request, string $uuid)
    {
        abort_unless($request->user()->can('appointments.update'), 403);
        $appointment = Appointment::where('uuid', $uuid)->firstOrFail();
        if (! in_array($appointment->status, ['scheduled', 'confirmed'], true)) {
            return redirect()->route('appointments.show', $uuid)->with('error', __('ui.appointment_not_editable'));
        }

        return view('appointments.edit', array_merge($this->formData(), compact('appointment')));
    }

    public function update(UpdateAppointmentRequest $request, string $uuid)
    {
        abort_unless($request->user()->can('appointments.update'), 403);
        $appointment = Appointment::where('uuid', $uuid)->firstOrFail();
        $updated = $this->appointments->update($appointment, $request->validated());

        return redirect()->route('appointments.show', $updated->uuid)->with('success', __('ui.appointment_updated'));
    }

    public function status(Request $request, string $uuid)
    {
        abort_unless($request->user()->can('appointments.manage-status'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,completed,cancelled,no_show'],
            'cancellation_reason' => ['nullable', 'required_if:status,cancelled', 'string', 'max:1000'],
        ]);
        $appointment = Appointment::where('uuid', $uuid)->firstOrFail();
        $this->appointments->changeStatus($appointment, $data['status'], $data['cancellation_reason'] ?? null);

        return redirect()->route('appointments.show', $uuid)->with('success', __('ui.appointment_status_updated'));
    }

    private function formData(): array
    {
        return [
            'patients' => Patient::query()->where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get(),
            'doctors' => Doctor::query()->with('user')->where('status', 'active')->get()->sortBy(fn ($d) => $d->user?->name),
            'rooms' => Room::query()->where('status', 'active')->orderBy('name')->get(),
            'services' => Service::query()->with('doctors')->where('status', 'active')->orderBy('name')->get(),
        ];
    }
}
