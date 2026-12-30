<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddPaymentRequest;
use App\Http\Requests\CancelInvoiceRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Appointment;
use App\Models\ClinicalEncounter;
use App\Models\Invoice;
use App\Models\Patient;
use App\Services\BillingService;
use Illuminate\Http\Request;

class InvoiceWebController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,draft,issued,partially_paid,paid,cancelled'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'in:15,25,50,100'],
        ]);
        $perPage = (int) ($validated['per_page'] ?? 15);
        $baseQuery = Invoice::query();

        $invoices = Invoice::with(['patient', 'items'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->string('search')->toString());
                $q->where(function ($search) use ($term) {
                    $search->where('invoice_number', 'like', "%{$term}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('status') && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')))
            ->latest()->paginate($perPage)->withQueryString();

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
            'outstanding' => (clone $baseQuery)->whereIn('status', ['issued', 'partially_paid'])->count(),
            'paid' => (clone $baseQuery)->where('status', 'paid')->count(),
        ];

        return view('invoices.index', compact('invoices', 'summary'));
    }

    public function create()
    {
        $patients = Patient::where('status', 'active')->orderBy('last_name')->get();
        $encounters = ClinicalEncounter::with('patient')->latest('started_at')->limit(100)->get();
        $appointments = Appointment::with('patient')->latest('starts_at')->limit(100)->get();

        return view('invoices.create', compact('patients', 'encounters', 'appointments'));
    }

    public function store(StoreInvoiceRequest $request, BillingService $service)
    {
        $invoice = $service->create($request->validated());

        return redirect()->route('invoices.show', $invoice->uuid)->with('success', __('ui.invoice_created'));
    }

    public function show(string $uuid)
    {
        $invoice = Invoice::where('uuid', $uuid)->with(['patient', 'encounter', 'appointment', 'items', 'payments.receiver'])->firstOrFail();

        return view('invoices.show', compact('invoice'));
    }

    public function issue(string $uuid, BillingService $service)
    {
        $invoice = Invoice::where('uuid', $uuid)->firstOrFail();
        $service->issue($invoice);

        return back()->with('success', __('ui.invoice_issued'));
    }

    public function payment(AddPaymentRequest $request, string $uuid, BillingService $service)
    {
        $invoice = Invoice::where('uuid', $uuid)->firstOrFail();
        $service->addPayment($invoice, $request->validated());

        return back()->with('success', __('ui.payment_saved'));
    }

    public function cancel(CancelInvoiceRequest $request, string $uuid, BillingService $service)
    {
        $invoice = Invoice::where('uuid', $uuid)->firstOrFail();
        $service->cancel($invoice, $request->validated()['reason']);

        return back()->with('success', __('ui.invoice_cancelled'));
    }
}
