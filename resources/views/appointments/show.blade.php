@extends('layouts.app')
@section('title', __('ui.appointment_details'))
@section('page-title', __('ui.appointment_details'))
@section('content')
@if(session('success'))<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
@if(session('error'))<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">{{ session('error') }}</div>@endif
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div><a href="{{ route('appointments.index') }}" class="text-sm font-bold text-teal-700">← {{ __('ui.back_to_appointments') }}</a><h2 class="mt-2 text-2xl font-black">{{ __('ui.appointment_details') }}</h2><p class="mt-1 text-sm text-slate-500">#{{ $appointment->uuid }}</p></div>
    @can('appointments.update') @if(in_array($appointment->status,['scheduled','confirmed']))<a href="{{ route('appointments.edit',$appointment->uuid) }}" class="rounded-xl bg-teal-600 px-4 py-3 text-sm font-bold text-white">{{ __('ui.edit_appointment') }}</a>@endif @endcan
</div>
<div class="grid gap-5 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-4 font-extrabold">{{ __('ui.appointment_information') }}</h3>
        <dl class="space-y-4 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __('ui.patient') }}</dt><dd class="font-bold">{{ $appointment->patient?->first_name }} {{ $appointment->patient?->last_name }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __('ui.doctor') }}</dt><dd class="font-bold">{{ $appointment->doctor?->user?->name ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __('ui.service') }}</dt><dd class="font-bold">{{ $appointment->service_name_snapshot ?: $appointment->service?->name }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __('ui.room') }}</dt><dd class="font-bold">{{ $appointment->room?->name ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __('ui.date_time') }}</dt><dd class="text-end font-bold"><span data-medi-display-date="{{ $appointment->starts_at?->toIso8601String() }}">{{ $appointment->starts_at?->format('Y-m-d') }}</span><br>{{ $appointment->starts_at?->format('H:i') }} – {{ $appointment->ends_at?->format('H:i') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __('ui.status') }}</dt><dd><span class="status-confirmed">{{ __('ui.status_'.$appointment->status) }}</span></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __('ui.service_price') }}</dt><dd class="font-bold">{{ number_format((float)$appointment->service_price,2) }} {{ $appointment->currency }}</dd></div>
        </dl>
        @if($appointment->reason)<div class="mt-5 border-t border-slate-100 pt-4"><div class="text-xs font-bold text-slate-500">{{ __('ui.reason') }}</div><p class="mt-2 text-sm">{{ $appointment->reason }}</p></div>@endif
        @if($appointment->internal_notes)<div class="mt-4"><div class="text-xs font-bold text-slate-500">{{ __('ui.internal_notes') }}</div><p class="mt-2 text-sm">{{ $appointment->internal_notes }}</p></div>@endif
    </section>
    @can('appointments.manage-status')
    @if(in_array($appointment->status,['scheduled','confirmed']))
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-4 font-extrabold">{{ __('ui.update_appointment_status') }}</h3>
        <form method="POST" action="{{ route('appointments.status',$appointment->uuid) }}" class="space-y-4">@csrf @method('PATCH')
            <label class="block text-sm font-semibold">{{ __('ui.new_status') }}
                <select name="status" required class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3">
                    @if($appointment->status==='scheduled')<option value="confirmed">{{ __('ui.status_confirmed') }}</option>@endif
                    @if($appointment->status==='confirmed')
                        <option value="completed">{{ __('ui.status_completed') }}</option>
                        <option value="no_show">{{ __('ui.status_no_show') }}</option>
                    @endif
                    <option value="cancelled">{{ __('ui.status_cancelled') }}</option>
                </select>
            </label>
            <label class="block text-sm font-semibold">{{ __('ui.cancellation_reason') }} <span class="text-xs font-normal text-slate-400">{{ __('ui.optional_for_cancel') }}</span>
                <textarea name="cancellation_reason" rows="3" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm"></textarea>
            </label>
            <button class="rounded-xl bg-slate-800 px-5 py-3 text-sm font-bold text-white">{{ __('ui.update_status') }}</button>
        </form>
    </section>
    @endif
    @endcan
</div>
@endsection
