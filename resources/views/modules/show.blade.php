@extends('layouts.app')
@section('title', __('ui.'.$config['title']))
@section('page-title', __('ui.record_details'))
@section('content')
<div class="mb-5"><a href="{{ url('/'.$module) }}" class="text-sm font-bold text-teal-700">← {{ __('ui.back_to_list') }}</a></div>
<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><h2 class="mb-6 text-xl font-black">{{ __('ui.record_details') }}</h2><dl class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
@foreach($config['columns'] as $field)
<div class="rounded-xl bg-slate-50 p-4"><dt class="text-xs font-semibold text-slate-500">{{ __('ui.field_'.$field) }}</dt><dd class="mt-2 break-words text-sm font-bold">@php($value = data_get($record, $field)) @if(in_array($field, ['patient_id','doctor_id','user_id'])){{ $field === 'patient_id' ? ($record->patient?->first_name.' '.$record->patient?->last_name) : ($field === 'doctor_id' ? ($record->doctor?->user?->name ?? '—') : ($record->user?->name ?? '—')) }}@elseif($value instanceof \DateTimeInterface)<span data-medi-display-date="{{ $value->format('c') }}">{{ $value->format('Y-m-d H:i') }}</span>@elseif($field === 'is_active'){{ $value ? __('ui.active') : __('ui.inactive') }}@else{{ is_scalar($value) ? $value : '—' }}@endif</dd></div>
@endforeach
</dl></div>
@endsection
