<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportsService
{
    private function range(array $filters): array
    {
        $from = Carbon::parse($filters['from'] ?? now()->toDateString())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now()->toDateString())->endOfDay();

        return [$from, $to];
    }

    public function dashboard(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $appointments = Appointment::query()->whereBetween('starts_at', [$from, $to]);
        $payments = Payment::query()->where('status', 'completed')->whereBetween('paid_at', [$from, $to]);

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'patients' => [
                'total' => Patient::count(),
                'new_in_period' => Patient::whereBetween('created_at', [$from, $to])->count(),
            ],
            'appointments' => [
                'total' => (clone $appointments)->count(),
                'by_status' => (clone $appointments)->select('status', DB::raw('COUNT(*) as total'))
                    ->groupBy('status')->orderBy('status')->get(),
            ],
            'payments' => $payments->select('currency', DB::raw('SUM(amount) as total'))
                ->groupBy('currency')->orderBy('currency')->get(),
            'outstanding_invoices' => Invoice::whereIn('status', ['issued', 'partially_paid'])
                ->select('currency', DB::raw('COUNT(*) as invoice_count'), DB::raw('SUM(due_amount) as due_total'))
                ->groupBy('currency')->orderBy('currency')->get(),
        ];
    }

    public function appointments(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $query = Appointment::query()->whereBetween('starts_at', [$from, $to]);
        if (! empty($filters['doctor_id'])) {
            $query->where('doctor_id', $filters['doctor_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $byStatus = (clone $query)->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->orderBy('status')->get();
        $byDoctor = (clone $query)->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->leftJoin('users', 'users.id', '=', 'doctors.user_id')
            ->select('doctors.id as doctor_id', 'doctors.uuid as doctor_uuid', 'users.name as doctor_name',
                DB::raw('COUNT(appointments.id) as total'))
            ->groupBy('doctors.id', 'doctors.uuid', 'users.name')->orderByDesc('total')->get();

        return ['period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'total' => (clone $query)->count(), 'by_status' => $byStatus, 'by_doctor' => $byDoctor];
    }

    public function financial(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $payments = Payment::query()->where('status', 'completed')->whereBetween('paid_at', [$from, $to]);
        $received = (clone $payments)->select('currency', DB::raw('SUM(amount) as amount'), DB::raw('COUNT(*) as payment_count'))
            ->groupBy('currency')->orderBy('currency')->get();

        $invoices = Invoice::query()->whereIn('status', ['issued', 'partially_paid', 'paid'])
            ->whereBetween('issued_date', [$from->toDateString(), $to->toDateString()]);
        $issued = (clone $invoices)->select('currency', DB::raw('SUM(total_amount) as total_amount'),
            DB::raw('SUM(paid_amount) as recorded_paid_amount'), DB::raw('SUM(due_amount) as due_amount'),
            DB::raw('COUNT(*) as invoice_count'))->groupBy('currency')->orderBy('currency')->get();

        $outstanding = Invoice::query()->whereIn('status', ['issued', 'partially_paid'])
            ->select('currency', DB::raw('COUNT(*) as invoice_count'), DB::raw('SUM(due_amount) as due_amount'))
            ->groupBy('currency')->orderBy('currency')->get();

        return ['period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'payments_received' => $received, 'invoices_issued' => $issued, 'outstanding' => $outstanding];
    }

    public function patients(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $newPatients = Patient::query()->whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->groupBy(DB::raw('DATE(created_at)'))->orderBy('date')->get();
        $visits = Appointment::query()->whereBetween('starts_at', [$from, $to])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->selectRaw('DATE(starts_at) as date, COUNT(*) as total')
            ->groupBy(DB::raw('DATE(starts_at)'))->orderBy('date')->get();

        return ['period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'new_patients' => $newPatients, 'visits' => $visits];
    }

    public function doctors(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $rows = Appointment::query()->whereBetween('appointments.starts_at', [$from, $to])
            ->whereNotIn('appointments.status', ['cancelled', 'no_show'])
            ->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->leftJoin('users', 'users.id', '=', 'doctors.user_id')
            ->leftJoin('invoices', function ($join) {
                $join->on('invoices.appointment_id', '=', 'appointments.id')
                    ->whereNull('invoices.deleted_at')->whereIn('invoices.status', ['issued', 'partially_paid', 'paid']);
            })
            ->select('doctors.id as doctor_id', 'doctors.uuid as doctor_uuid', 'users.name as doctor_name',
                DB::raw('COUNT(DISTINCT appointments.id) as visit_count'),
                DB::raw('COALESCE(SUM(DISTINCT invoices.total_amount), 0) as invoiced_total'))
            ->groupBy('doctors.id', 'doctors.uuid', 'users.name')->orderByDesc('visit_count')->get();

        // Revenue is reported separately from visit counts to avoid multiplying invoice values across joins.
        $revenue = Payment::query()->where('payments.status', 'completed')->whereBetween('payments.paid_at', [$from, $to])
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->join('appointments', 'appointments.id', '=', 'invoices.appointment_id')
            ->select('appointments.doctor_id', 'payments.currency', DB::raw('SUM(payments.amount) as received_amount'))
            ->groupBy('appointments.doctor_id', 'payments.currency')->get()->groupBy('doctor_id');

        return ['period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'doctors' => $rows->map(function ($row) use ($revenue) {
                $row->payments_received = $revenue->get($row->doctor_id, collect())->values();

                return $row;
            })];
    }
}
