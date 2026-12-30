<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClinicalDiagnosisRequest;
use App\Http\Requests\StoreClinicalEncounterRequest;
use App\Http\Requests\StoreClinicalNoteRequest;
use App\Http\Requests\StoreClinicalVitalSignRequest;
use App\Models\Appointment;
use App\Models\ClinicalEncounter;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\ClinicalEncounterService;
use Illuminate\Http\Request;

class ClinicalEncounterWebController extends Controller
{
    public function index(Request $request)
    {
        $encounters = ClinicalEncounter::query()->with(['patient', 'doctor.user'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->string('search')->toString());
                $q->where(function ($search) use ($term) {
                    $search->whereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%"))
                        ->orWhere('summary', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('status') && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->when($request->user()->hasRole('doctor'), fn ($q) => $q->where('doctor_id', $request->user()->doctor?->id))
            ->latest('started_at')->paginate(15)->withQueryString();

        return view('encounters.index', compact('encounters'));
    }

    public function create(Request $request)
    {
        $patients = Patient::where('status', 'active')->orderBy('last_name')->orderBy('first_name')->get();
        $doctors = Doctor::with('user')->where('status', 'active')->get();
        $appointments = Appointment::with('patient')->whereIn('status', ['scheduled', 'confirmed', 'checked_in', 'in_progress'])
            ->whereDoesntHave('encounter')->latest('starts_at')->limit(100)->get();
        $selectedPatient = $request->query('patient_id');

        return view('encounters.create', compact('patients', 'doctors', 'appointments', 'selectedPatient'));
    }

    public function store(StoreClinicalEncounterRequest $request, ClinicalEncounterService $service)
    {
        $data = $request->validated();
        if ($request->user()->hasRole('doctor')) {
            $data['doctor_id'] = $request->user()->doctor?->id;
        }
        $encounter = $service->create($data);

        return redirect()->route('encounters.show', $encounter->uuid)->with('success', __('ui.encounter_created'));
    }

    public function show(string $uuid)
    {
        $encounter = ClinicalEncounter::where('uuid', $uuid)->with([
            'patient', 'doctor.user', 'appointment', 'note', 'vitalSigns.recorder', 'diagnoses.recorder',
        ])->firstOrFail();
        if (auth()->user()->hasRole('doctor')) {
            abort_unless($encounter->doctor_id === auth()->user()->doctor?->id, 403);
        }

        return view('encounters.show', compact('encounter'));
    }

    public function note(StoreClinicalNoteRequest $request, string $uuid, ClinicalEncounterService $service)
    {
        $encounter = $this->editableEncounter($uuid);
        $service->saveNote($encounter, $request->validated());

        return back()->with('success', __('ui.note_saved'));
    }

    public function vital(StoreClinicalVitalSignRequest $request, string $uuid, ClinicalEncounterService $service)
    {
        $encounter = $this->editableEncounter($uuid);
        $service->addVitalSign($encounter, $request->validated());

        return back()->with('success', __('ui.vitals_saved'));
    }

    public function diagnosis(StoreClinicalDiagnosisRequest $request, string $uuid, ClinicalEncounterService $service)
    {
        $encounter = $this->editableEncounter($uuid);
        $service->addDiagnosis($encounter, $request->validated());

        return back()->with('success', __('ui.diagnosis_saved'));
    }

    public function complete(string $uuid, ClinicalEncounterService $service)
    {
        $encounter = $this->editableEncounter($uuid);
        $service->complete($encounter);

        return back()->with('success', __('ui.encounter_completed'));
    }

    private function editableEncounter(string $uuid): ClinicalEncounter
    {
        $encounter = ClinicalEncounter::where('uuid', $uuid)->firstOrFail();
        if (auth()->user()->hasRole('doctor')) {
            abort_unless($encounter->doctor_id === auth()->user()->doctor?->id, 403);
        }
        abort_unless($encounter->status === 'open', 403);

        return $encounter;
    }
}
