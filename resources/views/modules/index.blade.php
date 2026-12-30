@extends('layouts.app')
@section('title', __('ui.'.$config['title']))
@section('page-title', __('ui.'.$config['title']))
@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div><p class="text-sm text-slate-500">{{ __('ui.module_workspace') }}</p><h2 class="mt-1 text-2xl font-black">{{ __('ui.'.$config['title']) }}</h2></div>
    <form method="GET" class="flex w-full max-w-lg gap-2"><input name="search" value="{{ $term }}" placeholder="{{ __('ui.search_records') }}" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-teal-500"><button class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white">{{ __('ui.search') }}</button>@if($term)<a href="{{ url('/'.$module) }}" class="rounded-xl border border-slate-200 px-4 py-3 text-sm">{{ __('ui.clear') }}</a>@endif</form>
</div>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><span class="text-sm font-semibold text-slate-500">{{ __('ui.records_count', ['count' => $records->total()]) }}</span><span class="text-xs text-slate-400">{{ __('ui.page') }} {{ $records->currentPage() }} / {{ $records->lastPage() ?: 1 }}</span></div>
    <div class="overflow-x-auto"><table class="w-full min-w-[650px] text-start text-sm"><thead class="bg-slate-50 text-xs text-slate-500"><tr>@foreach($config['columns'] as $field)<th class="px-5 py-3 text-start font-bold">{{ __('ui.field_'.$field) }}</th>@endforeach<th class="px-5 py-3 text-start">{{ __('ui.actions') }}</th></tr></thead><tbody class="divide-y divide-slate-100">
    @forelse($records as $record)
        <tr class="hover:bg-slate-50/70">@foreach($config['columns'] as $field)<td class="px-5 py-4 {{ $loop->first ? 'font-semibold' : 'text-slate-600' }}">@php($value = data_get($record, $field)) @if(in_array($field, ['patient_id','doctor_id','user_id'])){{ $field === 'patient_id' ? ($record->patient?->first_name.' '.$record->patient?->last_name) : ($field === 'doctor_id' ? ($record->doctor?->user?->name ?? '—') : ($record->user?->name ?? '—')) }}@elseif($value instanceof \DateTimeInterface)<span data-medi-display-date="{{ $value->format('c') }}">{{ $value->format('Y-m-d H:i') }}</span>@elseif($field === 'is_active'){{ $value ? __('ui.active') : __('ui.inactive') }}@else{{ is_scalar($value) ? $value : '—' }}@endif</td>@endforeach<td class="px-5 py-4"><a class="font-bold text-teal-700 hover:underline" href="{{ url('/'.$module.'/'.$record->getKey()) }}">{{ __('ui.view_details') }}</a></td></tr>
    @empty<tr><td colspan="{{ count($config['columns']) + 1 }}" class="px-5 py-12 text-center text-slate-400">{{ __('ui.no_records') }}</td></tr>@endforelse
    </tbody></table></div>
    <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
</div>
@endsection
