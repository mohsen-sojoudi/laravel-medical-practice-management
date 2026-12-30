@extends('layouts.app')
@section('title', __('ui.reports'))
@section('page-title', __('ui.reports'))
@section('content')
<div class="mb-6"><p class="text-sm text-slate-500">{{ __('ui.report_summary') }}</p><h2 class="mt-1 text-2xl font-black">{{ __('ui.reports') }}</h2></div>
<form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
    <label class="text-sm font-semibold">{{ __('ui.from_date') }}<input type="hidden" name="from" value="{{ $filters['from'] }}" data-medi-date-value><input type="text" readonly data-medi-date-picker placeholder="{{ __('ui.select_date') }}" class="mt-2 block rounded-xl border border-slate-200 px-3 py-2"></label>
    <label class="text-sm font-semibold">{{ __('ui.to_date') }}<input type="hidden" name="to" value="{{ $filters['to'] }}" data-medi-date-value><input type="text" readonly data-medi-date-picker placeholder="{{ __('ui.select_date') }}" class="mt-2 block rounded-xl border border-slate-200 px-3 py-2"></label>
    <button class="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white">{{ __('ui.apply_filters') }}</button>
    <a href="{{ route('reports.export.excel', $filters) }}" class="rounded-xl border border-emerald-300 bg-emerald-50 px-5 py-2.5 text-sm font-bold text-emerald-800">{{ __('ui.export_excel') }}</a>
    <a href="{{ route('reports.export.pdf', $filters) }}" target="_blank" rel="noopener" class="rounded-xl border border-rose-300 bg-rose-50 px-5 py-2.5 text-sm font-bold text-rose-800">{{ __('ui.export_pdf') }}</a>
</form>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><div class="text-sm text-slate-500">{{ __('ui.registered_patients') }}</div><div class="mt-3 text-2xl font-black">{{ number_format($report['patients']['total']) }}</div><p class="mt-1 text-xs text-slate-400">{{ __('ui.new_patients_in_period') }}: {{ number_format($report['patients']['new_in_period']) }}</p></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><div class="text-sm text-slate-500">{{ __('ui.appointments') }}</div><div class="mt-3 text-2xl font-black">{{ number_format($report['appointments']['total']) }}</div></div>
    @foreach($report['payments'] as $payment)<div class="rounded-2xl border border-slate-200 bg-white p-5"><div class="text-sm text-slate-500">{{ __('ui.received_payments') }} · {{ $payment->currency }}</div><div class="mt-3 text-2xl font-black">{{ number_format($payment->total, 2) }}</div></div>@endforeach
</div>
<div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
    <h3 class="font-extrabold">{{ __('ui.appointment_status') }}</h3>
    <div class="mt-4 divide-y divide-slate-100">
        @forelse($report['appointments']['by_status'] as $row)
            <div class="flex justify-between py-3 text-sm"><span>{{ __('ui.status_'.$row->status) }}</span><strong>{{ number_format($row->total) }}</strong></div>
        @empty
            <p class="py-4 text-sm text-slate-400">{{ __('ui.no_report_data') }}</p>
        @endforelse
    </div>
</div>
@endsection
