<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicalEncounter;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = Carbon::today();
        $start = $today->copy()->startOfDay();
        $end = $today->copy()->endOfDay();

        $todayAppointments = Appointment::query()
            ->with(['patient:id,first_name,last_name', 'doctor.user:id,name'])
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        $appointmentCounts = Appointment::query()
            ->whereBetween('starts_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')->pluck('aggregate', 'status');

        $completedVisits = ClinicalEncounter::query()
            ->whereBetween('started_at', [$start, $end])
            ->where('status', 'completed')->count();

        $payments = Payment::query()
            ->where('status', 'completed')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('currency, SUM(amount) as total, COUNT(*) as payment_count')
            ->groupBy('currency')->get();

        $outstandingInvoices = Invoice::query()
            ->whereIn('status', ['issued', 'partially_paid'])
            ->count();

        $pendingAppointments = (int) ($appointmentCounts['scheduled'] ?? 0)
            + (int) ($appointmentCounts['confirmed'] ?? 0);

        return view('dashboard.index', [
            'todayAppointments' => $todayAppointments,
            'todayAppointmentCount' => (int) $appointmentCounts->sum(),
            'completedVisits' => $completedVisits,
            'pendingAppointments' => $pendingAppointments,
            'patientCount' => Patient::count(),
            'newPatientsToday' => Patient::whereBetween('created_at', [$start, $end])->count(),
            'payments' => $payments,
            'outstandingInvoices' => $outstandingInvoices,
            'appointmentCounts' => $appointmentCounts,
        ]);
    }
}
