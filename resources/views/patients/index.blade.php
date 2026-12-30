@extends('layouts.app')
@section('title', __('ui.patients'))
@section('page-title', __('ui.patients'))
@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div><p class="text-sm text-slate-500">{{ __('ui.patient_records_description') }}</p><h2 class="mt-1 text-2xl font-black">{{ __('ui.patients') }}</h2></div>
    @can('patients.create')<a href="{{ route('patients.create') }}" class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white hover:bg-teal-700">+ {{ __('ui.new_patient') }}</a>@endcan
</div>
<form method="GET" class="mb-4 flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-3">
    <input name="search" value="{{ request('search') }}" placeholder="{{ __('ui.search_patients_placeholder') }}" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
    <select name="status" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm"><option value="all">{{ __('ui.all_statuses') }}</option><option value="active" @selected(request('status')==='active')>{{ __('ui.active') }}</option><option value="inactive" @selected(request('status')==='inactive')>{{ __('ui.inactive') }}</option></select>
    <button class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-bold text-white">{{ __('ui.search') }}</button>
    @if(request()->hasAny(['search','status']))<a href="{{ route('patients.index') }}" class="rounded-xl border px-4 py-2.5 text-sm">{{ __('ui.clear') }}</a>@endif
</form>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white"><div class="border-b border-slate-100 px-5 py-4 text-sm text-slate-500">{{ __('ui.records_count',['count'=>$patients->total()]) }}</div><div class="overflow-x-auto"><table class="w-full min-w-[760px] text-sm"><thead class="bg-slate-50 text-xs text-slate-500"><tr><th class="px-5 py-3 text-start">{{ __('ui.field_medical_record_number') }}</th><th class="px-5 py-3 text-start">{{ __('ui.patient') }}</th><th class="px-5 py-3 text-start">{{ __('ui.field_phone') }}</th><th class="px-5 py-3 text-start">{{ __('ui.field_email') }}</th><th class="px-5 py-3 text-start">{{ __('ui.status') }}</th><th class="px-5 py-3 text-start">{{ __('ui.actions') }}</th></tr></thead><tbody class="divide-y divide-slate-100">
@forelse($patients as $patient)<tr class="hover:bg-slate-50"><td class="px-5 py-4 font-bold">{{ $patient->medical_record_number }}</td><td class="px-5 py-4"><a class="font-bold text-teal-700 hover:underline" href="{{ route('patients.show',$patient->uuid) }}">{{ $patient->first_name }} {{ $patient->last_name }}</a></td><td class="px-5 py-4">{{ $patient->phone ?: '—' }}</td><td class="px-5 py-4">{{ $patient->email ?: '—' }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $patient->status==='active'?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500' }}">{{ __('ui.'.$patient->status) }}</span></td><td class="px-5 py-4"><a class="font-bold text-teal-700" href="{{ route('patients.show',$patient->uuid) }}">{{ __('ui.view_details') }}</a></td></tr>
@empty<tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">{{ __('ui.no_patients_found') }}</td></tr>@endforelse
</tbody></table></div><div class="border-t border-slate-100 px-5 py-4">{{ $patients->links() }}</div></div>
@endsection
