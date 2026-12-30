@extends('layouts.app')
@section('title', __('ui.appointments'))
@section('page-title', __('ui.appointments'))
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm text-slate-500">{{ __('ui.appointments_description') }}</p>
        <h2 class="mt-1 text-2xl font-black">{{ __('ui.appointments') }}</h2>
    </div>
    @can('appointments.create')
        <a href="{{ route('appointments.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-teal-700">
            <span aria-hidden="true">＋</span> {{ __('ui.new_appointment') }}
        </a>
    @endcan
</div>

@if(session('success'))<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
@if(session('error'))<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">{{ session('error') }}</div>@endif

<form method="GET" action="{{ route('appointments.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-4">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <label class="text-xs font-bold text-slate-600 xl:col-span-2">{{ __('ui.search') }}
            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('ui.search_appointments_placeholder') }}" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal">
        </label>
        <label class="text-xs font-bold text-slate-600">{{ __('ui.status') }}
            <select name="status" class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-normal">
                <option value="">{{ __('ui.all_statuses') }}</option>
                @foreach(['scheduled','confirmed','completed','cancelled','no_show'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ __('ui.status_'.$st) }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-bold text-slate-600">{{ __('ui.from_date') }}
            <input type="hidden" name="from" value="{{ $filters['from'] ?? '' }}" data-medi-date-value>
            <input type="text" readonly data-medi-date-picker class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal" placeholder="{{ __('ui.select_date') }}">
        </label>
        <label class="text-xs font-bold text-slate-600">{{ __('ui.to_date') }}
            <input type="hidden" name="to" value="{{ $filters['to'] ?? '' }}" data-medi-date-value>
            <input type="text" readonly data-medi-date-picker class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal" placeholder="{{ __('ui.select_date') }}">
        </label>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <button class="rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-bold text-white">{{ __('ui.apply_filters') }}</button>
        <a href="{{ route('appointments.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-600">{{ __('ui.clear_filters') }}</a>
        <label class="ms-auto flex items-center gap-2 text-xs text-slate-500">{{ __('ui.per_page') }}
            <select name="per_page" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-2 py-2">
                @foreach([10,15,20,30,50] as $n)<option value="{{ $n }}" @selected(($filters['per_page'] ?? 15)==$n)>{{ $n }}</option>@endforeach
            </select>
        </label>
    </div>
</form>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
        <h3 class="font-extrabold">{{ __('ui.appointment_list') }}</h3>
        <span class="text-xs text-slate-500">{{ __('ui.records_count', ['count' => $appointments->total()]) }}</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[850px] text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-start">{{ __('ui.field_starts_at') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('ui.field_patient_id') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('ui.field_doctor_id') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('ui.field_status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('ui.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($appointments as $appointment)
                @php
                    $patientName = trim(($appointment->patient?->first_name ?? '').' '.($appointment->patient?->last_name ?? ''));
                    $doctorName = $appointment->doctor?->user?->name;
                    $statusClass = $appointment->status === 'completed' ? 'done' : (in_array($appointment->status, ['cancelled','no_show']) ? 'wait' : (in_array($appointment->status, ['checked_in','in_progress']) ? 'live' : 'confirmed'));
                @endphp
                <tr class="hover:bg-slate-50/70">
                    <td class="whitespace-nowrap px-4 py-4">
                        <div class="font-bold" data-medi-display-date="{{ $appointment->starts_at?->toIso8601String() }}">{{ $appointment->starts_at?->format('Y-m-d') }}</div>
                        <div class="mt-1 text-xs text-slate-500">{{ $appointment->starts_at?->format('H:i') ?? '—' }} – {{ $appointment->ends_at?->format('H:i') ?? '—' }}</div>
                    </td>
                    <td class="px-4 py-4 font-semibold">{{ $patientName !== '' ? $patientName : __('ui.unnamed_patient') }}</td>
                    <td class="px-4 py-4">{{ $doctorName ?: __('ui.not_assigned') }}</td>
                    <td class="px-4 py-4"><span class="status-{{ $statusClass }}">{{ __('ui.status_'.$appointment->status) }}</span></td>
                    <td class="px-4 py-4">
                        <div class="flex items-center gap-3">
                            <a class="font-bold text-teal-700" href="{{ route('appointments.show', $appointment->uuid) }}">{{ __('ui.view_details') }}</a>
                            @can('appointments.update')
                                @if(in_array($appointment->status, ['scheduled','confirmed']))
                                    <a class="font-bold text-slate-500" href="{{ route('appointments.edit', $appointment->uuid) }}">{{ __('ui.edit') }}</a>
                                @endif
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400">{{ __('ui.no_appointments_found') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm">
        <div class="text-xs text-slate-500">
            {{ __('ui.showing_results', ['first' => $appointments->firstItem() ?? 0, 'last' => $appointments->lastItem() ?? 0, 'total' => $appointments->total()]) }}
            <span class="mx-2">·</span>
            {{ __('ui.page_of', ['page' => $appointments->currentPage(), 'pages' => max(1, $appointments->lastPage())]) }}
        </div>
        @if($appointments->hasPages())
            <nav class="flex items-center gap-1" aria-label="{{ __('ui.pagination') }}">
                @if($appointments->onFirstPage())
                    <span class="rounded-lg border border-slate-200 px-3 py-2 text-slate-300">{{ __('ui.previous') }}</span>
                @else
                    <a href="{{ $appointments->previousPageUrl() }}" class="rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50">{{ __('ui.previous') }}</a>
                @endif
                @for($page = 1; $page <= $appointments->lastPage(); $page++)
                    @if($page === $appointments->currentPage())
                        <span aria-current="page" class="rounded-lg bg-teal-600 px-3 py-2 font-bold text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $appointments->url($page) }}" class="rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50">{{ $page }}</a>
                    @endif
                @endfor
                @if($appointments->hasMorePages())
                    <a href="{{ $appointments->nextPageUrl() }}" class="rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50">{{ __('ui.next') }}</a>
                @else
                    <span class="rounded-lg border border-slate-200 px-3 py-2 text-slate-300">{{ __('ui.next') }}</span>
                @endif
            </nav>
        @endif
    </div>
</div>
@endsection
