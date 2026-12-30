<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Models\Patient;
use App\Services\AuditLogService;
use App\Services\PatientRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientWebController extends Controller
{
    public function index(Request $request)
    {
        $patients = Patient::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = trim($request->string('search')->toString());
                $query->where(function ($sub) use ($term) {
                    $sub->where('medical_record_number', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('status') && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->latest('id')->paginate(15)->withQueryString();

        return view('patients.index', compact('patients'));
    }

    public function create()
    {
        return view('patients.create', ['patient' => new Patient]);
    }

    public function store(StorePatientRequest $request, PatientRegistrationService $registration, AuditLogService $audit)
    {
        $patient = DB::transaction(function () use ($request, $registration, $audit) {
            $patient = $registration->register($request->validated());
            $audit->record('patient.created', $patient, ['source' => 'web'], $request);

            return $patient;
        });

        return redirect()->route('patients.show', $patient->uuid)->with('success', __('ui.patient_created'));
    }

    public function show(string $uuid)
    {
        $patient = Patient::query()->where('uuid', $uuid)
            ->with(['contacts', 'emergencyContacts'])
            ->withCount(['contacts', 'emergencyContacts'])
            ->firstOrFail();
        $appointments = $encounters = $prescriptions = $invoices = collect();
        if (auth()->user()->can('patients.view-medical-record')) {
            $appointments = $patient->appointments()->latest('starts_at')->limit(8)->get();
            $encounters = $patient->encounters()->with('doctor.user')->latest('started_at')->limit(8)->get();
            $prescriptions = $patient->prescriptions()->latest()->limit(8)->get();
            $invoices = $patient->invoices()->latest()->limit(8)->get();
        }

        return view('patients.show', compact('patient', 'appointments', 'encounters', 'prescriptions', 'invoices'));
    }

    public function edit(string $uuid)
    {
        $patient = Patient::where('uuid', $uuid)->firstOrFail();

        return view('patients.edit', compact('patient'));
    }

    public function update(UpdatePatientRequest $request, string $uuid, AuditLogService $audit)
    {
        $patient = Patient::where('uuid', $uuid)->firstOrFail();
        $patient->fill($request->validated());
        if ($patient->isDirty()) {
            $changed = array_keys($patient->getDirty());
            $patient->save();
            $audit->record('patient.updated', $patient, ['changed_fields' => $changed, 'source' => 'web'], $request);
        }

        return redirect()->route('patients.show', $patient->uuid)->with('success', __('ui.patient_updated'));
    }

    public function status(Request $request, string $uuid, AuditLogService $audit)
    {
        $data = $request->validate(['status' => ['required', 'in:active,inactive']]);
        $patient = Patient::where('uuid', $uuid)->firstOrFail();
        $patient->update(['status' => $data['status']]);
        $audit->record('patient.status_updated', $patient, ['status' => $data['status']], $request);

        return back()->with('success', __('ui.status_updated'));
    }

    public function addContact(Request $request, string $uuid)
    {
        $data = $request->validate([
            'type' => ['required', 'in:phone,email,other'],
            'label' => ['nullable', 'string', 'max:100'],
            'value' => ['required', 'string', 'max:255'],
            'is_primary' => ['nullable', 'boolean'],
        ]);
        $patient = Patient::where('uuid', $uuid)->firstOrFail();
        if (! empty($data['is_primary'])) {
            $patient->contacts()->update(['is_primary' => false]);
        }
        $patient->contacts()->create($data);

        return back()->with('success', __('ui.contact_added'));
    }

    public function deleteContact(string $uuid, int $contact)
    {
        $patient = Patient::where('uuid', $uuid)->firstOrFail();
        $patient->contacts()->whereKey($contact)->firstOrFail()->delete();

        return back()->with('success', __('ui.contact_deleted'));
    }

    public function addEmergencyContact(Request $request, string $uuid)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'is_primary' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $patient = Patient::where('uuid', $uuid)->firstOrFail();
        if (! empty($data['is_primary'])) {
            $patient->emergencyContacts()->update(['is_primary' => false]);
        }
        $patient->emergencyContacts()->create($data);

        return back()->with('success', __('ui.emergency_contact_added'));
    }

    public function deleteEmergencyContact(string $uuid, int $contact)
    {
        $patient = Patient::where('uuid', $uuid)->firstOrFail();
        $patient->emergencyContacts()->whereKey($contact)->firstOrFail()->delete();

        return back()->with('success', __('ui.contact_deleted'));
    }
}
