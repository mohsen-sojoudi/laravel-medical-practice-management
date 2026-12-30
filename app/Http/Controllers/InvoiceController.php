<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddPaymentRequest;
use App\Http\Requests\CancelInvoiceRequest;
use App\Http\Requests\InvoiceIndexRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;

class InvoiceController extends Controller
{
    public function __construct(
        private BillingService $service
    ) {}

    public function index(InvoiceIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $query = Invoice::query()
            ->with(['patient', 'items'])
            ->latest();

        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $result = $query->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $result->items(),
            'meta' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'total' => $result->total(),
                'per_page' => $result->perPage(),
            ],
        ]);
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = $this->service->create($request->validated());

        return response()->json([
            'message' => 'Invoice draft created.',
            'data' => $invoice,
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $invoice = Invoice::query()
            ->where('uuid', $uuid)
            ->with([
                'patient',
                'encounter',
                'appointment',
                'items',
                'payments',
            ])
            ->firstOrFail();

        return response()->json(['data' => $invoice]);
    }

    public function issue(string $uuid): JsonResponse
    {
        $invoice = Invoice::where('uuid', $uuid)->firstOrFail();

        return response()->json([
            'message' => 'Invoice issued.',
            'data' => $this->service->issue($invoice),
        ]);
    }

    public function addPayment(
        AddPaymentRequest $request,
        string $uuid
    ): JsonResponse {
        $invoice = Invoice::where('uuid', $uuid)->firstOrFail();

        $payment = $this->service->addPayment(
            $invoice,
            $request->validated()
        );

        return response()->json([
            'message' => 'Payment recorded successfully.',
            'data' => $payment,
        ], 201);
    }

    public function cancel(
        CancelInvoiceRequest $request,
        string $uuid
    ): JsonResponse {
        $invoice = Invoice::where('uuid', $uuid)->firstOrFail();

        $invoice = $this->service->cancel(
            $invoice,
            $request->validated()['reason']
        );

        return response()->json([
            'message' => 'Invoice cancelled.',
            'data' => $invoice,
        ]);
    }
}
