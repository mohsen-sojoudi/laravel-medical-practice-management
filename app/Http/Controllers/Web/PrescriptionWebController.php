<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelPrescriptionRequest;
use App\Http\Requests\StorePrescriptionRequest;
use App\Models\ClinicalEncounter;
use App\Models\Drug;
use App\Models\Prescription;
use App\Services\PrescriptionService;
use Illuminate\Http\Request;

class PrescriptionWebController extends Controller
{
    public function index(Request $request)
    {
        $prescriptions = Prescription::with(['patient', 'doctor.user', 'items'])
            ->when($request->user()->hasRole('doctor'), fn ($q) => $q->where('doctor_id', $request->user()->doctor?->id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->string('search')->toString());
                $q->whereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%"));
            })
            ->when($request->filled('status') && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(15)->withQueryString();

        return view('prescriptions.index', compact('prescriptions'));
    }

    public function create()
    {
        $encounters = ClinicalEncounter::with(['patient', 'doctor.user'])->where('status', 'open')
            ->when(auth()->user()->hasRole('doctor'), fn ($q) => $q->where('doctor_id', auth()->user()->doctor?->id))
            ->latest('started_at')->get();
        $drugs = Drug::where('is_active', true)->orderBy('generic_name')->get();

        return view('prescriptions.create', compact('encounters', 'drugs'));
    }

    public function store(StorePrescriptionRequest $request, PrescriptionService $service)
    {
        $prescription = $service->create($request->validated());

        return redirect()->route('prescriptions.show', $prescription->uuid)->with('success', __('ui.prescription_created'));
    }

    public function show(string $uuid)
    {
        $prescription = Prescription::where('uuid', $uuid)->with(['patient', 'doctor.user', 'encounter', 'items'])->firstOrFail();
        if (auth()->user()->hasRole('doctor')) {
            abort_unless($prescription->doctor_id === auth()->user()->doctor?->id, 403);
        }

        return view('prescriptions.show', compact('prescription'));
    }

    public function issue(string $uuid, PrescriptionService $service)
    {
        $prescription = Prescription::where('uuid', $uuid)->firstOrFail();
        if (auth()->user()->hasRole('doctor')) {
            abort_unless($prescription->doctor_id === auth()->user()->doctor?->id, 403);
        }
        $service->issue($prescription);

        return back()->with('success', __('ui.prescription_issued'));
    }

    public function cancel(CancelPrescriptionRequest $request, string $uuid, PrescriptionService $service)
    {
        $prescription = Prescription::where('uuid', $uuid)->firstOrFail();
        if (auth()->user()->hasRole('doctor')) {
            abort_unless($prescription->doctor_id === auth()->user()->doctor?->id, 403);
        }
        $service->cancel($prescription, $request->validated()['reason']);

        return back()->with('success', __('ui.prescription_cancelled'));
    }
}
