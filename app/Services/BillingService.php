<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicalEncounter;
use App\Models\Invoice;
use App\Models\Patient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data) {

            $patient = Patient::findOrFail($data['patient_id']);

            if (! empty($data['clinical_encounter_id'])) {
                $encounter = ClinicalEncounter::findOrFail(
                    $data['clinical_encounter_id']
                );

                if ($encounter->patient_id !== $patient->id) {
                    throw ValidationException::withMessages([
                        'clinical_encounter_id' => 'The encounter does not belong to this patient.',
                    ]);
                }
            }

            if (! empty($data['appointment_id'])) {
                $appointment = Appointment::findOrFail(
                    $data['appointment_id']
                );

                if ($appointment->patient_id !== $patient->id) {
                    throw ValidationException::withMessages([
                        'appointment_id' => 'The appointment does not belong to this patient.',
                    ]);
                }
            }

            $invoice = Invoice::create([
                'patient_id' => $patient->id,
                'clinical_encounter_id' => $data['clinical_encounter_id'] ?? null,
                'appointment_id' => $data['appointment_id'] ?? null,
                'currency' => $data['currency'] ?? 'IRR',
                'due_date' => $data['due_date'] ?? null,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $index => $item) {
                $gross = round(
                    (float) $item['quantity'] * (float) $item['unit_price'],
                    2
                );

                $discount = (float) ($item['discount_amount'] ?? 0);

                if ($discount > $gross) {
                    throw ValidationException::withMessages([
                        "items.$index.discount_amount" => 'Discount cannot exceed the item amount.',
                    ]);
                }

                $tax = (float) ($item['tax_amount'] ?? 0);
                $total = round($gross - $discount + $tax, 2);

                $invoice->items()->create([
                    'item_type' => $item['item_type'] ?? 'service',
                    'reference_id' => $item['reference_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $discount,
                    'tax_amount' => $tax,
                    'total_amount' => $total,
                    'sort_order' => $index,
                ]);
            }

            $this->recalculate($invoice);

            app(AuditLogService::class)->record(
                'invoice.created',
                $invoice,
                ['item_count' => $invoice->items()->count()]
            );

            return $invoice->load(['items', 'patient']);
        }, 5);
    }

    public function issue(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {

            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft invoices can be issued.',
                ]);
            }

            if (! $invoice->items()->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'An invoice must contain at least one item.',
                ]);
            }

            $this->recalculate($invoice);

            $invoice->update([
                'status' => 'issued',
                'issued_date' => now()->toDateString(),
            ]);

            app(AuditLogService::class)->record(
                'invoice.issued',
                $invoice,
                ['total_amount' => $invoice->total_amount]
            );

            return $invoice->load(['items', 'patient']);
        }, 5);
    }

    public function addPayment(Invoice $invoice, array $data)
    {
        return DB::transaction(function () use ($invoice, $data) {

            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (! in_array($invoice->status, ['issued', 'partially_paid'], true)) {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice cannot receive payments.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);

            if ($amount > (float) $invoice->due_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment exceeds the outstanding balance.',
                ]);
            }

            $payment = $invoice->payments()->create([
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'currency' => $invoice->currency,
                'status' => 'completed',
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'paid_at' => now(),
                'received_by' => Auth::id(),
            ]);

            $paid = (float) $invoice->paid_amount + $amount;
            $due = max(0, round((float) $invoice->total_amount - $paid, 2));

            $invoice->update([
                'paid_amount' => $paid,
                'due_amount' => $due,
                'status' => $due <= 0 ? 'paid' : 'partially_paid',
            ]);

            app(AuditLogService::class)->record(
                'invoice.payment_received',
                $invoice,
                [
                    'payment_id' => $payment->id,
                    'amount' => $amount,
                ]
            );

            return $payment;
        }, 5);
    }

    public function cancel(Invoice $invoice, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason) {

            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($invoice->status !== 'draft' && (float) $invoice->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'An invoice with recorded payments cannot be cancelled directly.',
                ]);
            }

            if (! in_array($invoice->status, ['draft', 'issued'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This invoice cannot be cancelled.',
                ]);
            }

            $invoice->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            app(AuditLogService::class)->record(
                'invoice.cancelled',
                $invoice,
                ['reason' => $reason]
            );

            return $invoice;
        }, 5);
    }

    private function recalculate(Invoice $invoice): void
    {
        $items = $invoice->items()->get();

        $subtotal = $items->sum(
            fn ($item) => (float) $item->quantity * (float) $item->unit_price
        );

        $discount = $items->sum('discount_amount');
        $tax = $items->sum('tax_amount');

        $total = max(0, round($subtotal - $discount + $tax, 2));

        $invoice->update([
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'paid_amount' => 0,
            'due_amount' => $total,
        ]);
    }
}
