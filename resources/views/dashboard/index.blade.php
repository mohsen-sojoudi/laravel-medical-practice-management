@extends('layouts.app')

@section('title', __('ui.dashboard'))
@section('page-title', __('ui.dashboard'))

@section('content')
@php
    $locale = app()->getLocale();
    $formatNumber = function ($value) use ($locale) {
        $formatted = number_format((float) $value);
        return $locale === 'fa'
            ? strtr($formatted, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹'])
            : $formatted;
    };
    $statusLabels = [
        'scheduled' => [__('ui.scheduled'), 'confirmed'],
        'confirmed' => [__('ui.confirmed'), 'confirmed'],
        'checked_in' => [__('ui.checked_in'), 'live'],
        'in_progress' => [__('ui.in_progress'), 'live'],
        'completed' => [__('ui.completed'), 'done'],
        'cancelled' => [__('ui.cancelled'), 'wait'],
        'no_show' => [__('ui.no_show'), 'wait'],
    ];
    $paymentCount = $payments->sum(fn ($row) => (int) $row->payment_count);
    $totalForStatus = max(1, (int) $todayAppointmentCount);
@endphp

<section class="mb-7 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
    <div>
        <div class="text-sm font-semibold text-teal-700">{{ __('ui.practice_overview') }}</div>
        <h2 class="mt-1 text-2xl font-black tracking-tight">{{ __('ui.good_day') }} 👋</h2>
        <p class="mt-2 text-sm text-slate-500">{{ __('ui.dashboard_intro') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 shadow-sm"
            x-data x-init="$el.textContent = window.MediDeskDate ? window.MediDeskDate.today() : new Intl.DateTimeFormat(document.documentElement.lang === 'fa' ? 'fa-IR-u-ca-persian' : 'en-GB', { dateStyle: 'full' }).format(new Date())">{{ now()->format('Y-m-d') }}</span>
        <a href="{{ url('/appointments/create') }}" class="inline-flex min-h-11 items-center rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-teal-700">＋ {{ __('ui.new_appointment') }}</a>
    </div>
</section>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="flex items-center justify-between gap-3"><span class="text-sm font-semibold text-slate-500">{{ __('ui.today_appointments') }}</span><span class="grid h-10 w-10 place-items-center rounded-xl bg-sky-50 text-lg text-sky-700">▣</span></div>
        <div class="mt-4 text-3xl font-black tabular-nums">{{ $formatNumber($todayAppointmentCount) }}</div>
        <p class="mt-2 text-xs text-slate-400">{{ __('ui.today_appointments_total') }}</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="flex items-center justify-between gap-3"><span class="text-sm font-semibold text-slate-500">{{ __('ui.registered_patients') }}</span><span class="grid h-10 w-10 place-items-center rounded-xl bg-violet-50 text-lg text-violet-700">♙</span></div>
        <div class="mt-4 text-3xl font-black tabular-nums">{{ $formatNumber($patientCount) }}</div>
        <p class="mt-2 text-xs text-slate-400">{{ __('ui.new_patients_today', ['count' => $formatNumber($newPatientsToday)]) }}</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="flex items-center justify-between gap-3"><span class="text-sm font-semibold text-slate-500">{{ __('ui.completed_visits') }}</span><span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-lg text-emerald-700">♡</span></div>
        <div class="mt-4 text-3xl font-black tabular-nums">{{ $formatNumber($completedVisits) }}</div>
        <p class="mt-2 text-xs text-slate-400">{{ __('ui.pending_appointments_count', ['count' => $formatNumber($pendingAppointments)]) }}</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="flex items-center justify-between gap-3"><span class="text-sm font-semibold text-slate-500">{{ __('ui.today_income') }}</span><span class="grid h-10 w-10 place-items-center rounded-xl bg-amber-50 text-lg text-amber-700">↗</span></div>
        <div class="mt-4 space-y-1">
            @forelse ($payments as $payment)
                <div class="text-xl font-black tabular-nums">{{ $formatNumber($payment->total) }} <span class="text-xs font-semibold text-slate-500">{{ $payment->currency }}</span></div>
            @empty
                <div class="text-3xl font-black tabular-nums">{{ $formatNumber(0) }}</div>
            @endforelse
        </div>
        <p class="mt-2 text-xs text-slate-400">{{ __('ui.completed_payments_count', ['count' => $formatNumber($paymentCount)]) }}</p>
    </article>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(300px,1fr)]">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div><h3 class="font-extrabold">{{ __('ui.today_appointments') }}</h3><p class="mt-1 text-xs text-slate-400">{{ __('ui.appointments_overview') }}</p></div>
            <a href="{{ url('/appointments') }}" class="shrink-0 text-xs font-bold text-teal-700 hover:text-teal-900">{{ __('ui.view_all') }} ←</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                    <th class="px-5 py-3 text-start font-semibold">{{ __('ui.time') }}</th>
                    <th class="px-5 py-3 text-start font-semibold">{{ __('ui.patient') }}</th>
                    <th class="px-5 py-3 text-start font-semibold">{{ __('ui.doctor') }}</th>
                    <th class="px-5 py-3 text-start font-semibold">{{ __('ui.status') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($todayAppointments as $appointment)
                    @php
                        $status = $statusLabels[$appointment->status] ?? [$appointment->status, 'confirmed'];
                        $patientName = trim(($appointment->patient?->first_name ?? '') . ' ' . ($appointment->patient?->last_name ?? '')) ?: __('ui.unnamed_patient');
                    @endphp
                    <tr class="transition hover:bg-slate-50/80">
                        <td class="px-5 py-4 font-bold tabular-nums">{{ $appointment->starts_at?->format('H:i') ?? '—' }}</td>
                        <td class="px-5 py-4 font-semibold">{{ $patientName }}</td>
                        <td class="px-5 py-4 text-slate-500">{{ $appointment->doctor?->user?->name ?? '—' }}</td>
                        <td class="px-5 py-4"><span class="status-{{ $status[1] }}">{{ $status[0] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-12 text-center text-sm text-slate-400">{{ __('ui.no_appointments_today') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3"><div><h3 class="font-extrabold">{{ __('ui.quick_actions') }}</h3><p class="mt-1 text-xs text-slate-400">{{ __('ui.quick_actions_text') }}</p></div><span class="text-xl text-slate-300">⌘</span></div>
        <div class="mt-5 grid grid-cols-2 gap-3">
            @foreach ([['＋', __('ui.new_patient'), '/patients/create'], ['▣', __('ui.new_appointment'), '/appointments/create'], ['♡', __('ui.start_visit'), '/clinical-encounters'], ['▤', __('ui.invoices'), '/invoices']] as $shortcut)
                <a href="{{ $shortcut[2] }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-teal-200 hover:bg-teal-50/50">
                    <span class="grid h-9 w-9 place-items-center rounded-lg bg-slate-100 text-lg text-slate-600 group-hover:bg-teal-100 group-hover:text-teal-700">{{ $shortcut[0] }}</span>
                    <span class="mt-3 block text-sm font-bold">{{ $shortcut[1] }}</span>
                </a>
            @endforeach
        </div>
    </section>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between"><h3 class="font-extrabold">{{ __('ui.appointment_status') }}</h3><span class="text-xs text-slate-400">{{ $formatNumber($todayAppointmentCount) }} {{ __('ui.total') }}</span></div>
        <div class="mt-5 space-y-4">
            @forelse ($appointmentCounts as $statusKey => $count)
                @php
                    $status = $statusLabels[$statusKey] ?? [$statusKey, 'confirmed'];
                    $percent = min(100, (int) round(((int) $count / $totalForStatus) * 100));
                @endphp
                <div>
                    <div class="mb-2 flex items-center justify-between gap-3 text-sm"><span class="text-slate-600">{{ $status[0] }}</span><strong class="tabular-nums">{{ $formatNumber($count) }}</strong></div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-teal-500" style="width: {{ $percent }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-slate-400">{{ __('ui.no_appointments_yet') }}</p>
            @endforelse
        </div>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3"><h3 class="font-extrabold">{{ __('ui.reminders') }}</h3><span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 font-bold text-amber-600">!</span></div>
        <div class="mt-4 rounded-xl bg-amber-50 p-4">
            <div class="text-sm font-bold text-amber-900">{{ __('ui.unpaid_invoices_count', ['count' => $formatNumber($outstandingInvoices)]) }}</div>
            <div class="mt-1 text-xs leading-6 text-amber-800/80">{{ __('ui.unpaid_invoices_description') }}</div>
            <a href="{{ url('/invoices') }}" class="mt-3 inline-flex text-xs font-bold text-amber-900 hover:underline">{{ __('ui.view_invoices') }} ←</a>
        </div>
    </section>
</div>
@endsection
