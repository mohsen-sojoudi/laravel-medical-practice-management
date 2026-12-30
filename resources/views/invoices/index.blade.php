@extends('layouts.app')
@section('title', __('ui.finance'))
@section('page-title', __('ui.finance'))
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">{{ __('ui.finance_description') }}</p>
        <h2 class="mt-1 text-2xl font-black">{{ __('ui.invoices') }}</h2>
    </div>
    @can('invoices.create')
        <a href="{{ route('invoices.create') }}" class="inline-flex items-center justify-center rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-teal-700">+ {{ __('ui.create_invoice') }}</a>
    @endcan
</div>

<div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        ['label' => __('ui.all_invoices'), 'value' => $summary['total'], 'tone' => 'slate'],
        ['label' => __('ui.draft'), 'value' => $summary['draft'], 'tone' => 'amber'],
        ['label' => __('ui.outstanding_invoices'), 'value' => $summary['outstanding'], 'tone' => 'rose'],
        ['label' => __('ui.paid'), 'value' => $summary['paid'], 'tone' => 'emerald'],
    ] as $card)
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold text-slate-500">{{ $card['label'] }}</div>
            <div class="mt-2 text-2xl font-black tabular-nums text-slate-800">{{ number_format($card['value']) }}</div>
        </div>
    @endforeach
</div>

<form method="GET" class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
        <label class="text-xs font-bold xl:col-span-2">{{ __('ui.search') }}
            <input name="search" value="{{ request('search') }}" placeholder="{{ __('ui.search_invoices_placeholder') }}" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal">
        </label>
        <label class="text-xs font-bold">{{ __('ui.status') }}
            <select name="status" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal">
                <option value="all">{{ __('ui.all_statuses') }}</option>
                @foreach(['draft','issued','partially_paid','paid','cancelled'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('ui.'.$status) }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-bold">{{ __('ui.from_date') }}
            <input type="text" readonly data-medi-date-picker placeholder="{{ __('ui.select_date') }}" class="mt-1.5 w-full cursor-pointer rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal">
            <input type="hidden" data-medi-date-value name="from" value="{{ request('from') }}">
        </label>
        <label class="text-xs font-bold">{{ __('ui.to_date') }}
            <input type="text" readonly data-medi-date-picker placeholder="{{ __('ui.select_date') }}" class="mt-1.5 w-full cursor-pointer rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal">
            <input type="hidden" data-medi-date-value name="to" value="{{ request('to') }}">
        </label>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <label class="text-xs font-bold text-slate-500">{{ __('ui.per_page') }}
            <select name="per_page" class="ms-1 rounded-lg border border-slate-200 px-2 py-2 text-xs">
                @foreach([15,25,50,100] as $size)<option value="{{ $size }}" @selected((int)request('per_page',15)===$size)>{{ $size }}</option>@endforeach
            </select>
        </label>
        <button class="rounded-xl bg-slate-800 px-5 py-2.5 text-xs font-bold text-white hover:bg-slate-700">{{ __('ui.apply_filters') }}</button>
        <a href="{{ route('invoices.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50">{{ __('ui.clear_filters') }}</a>
    </div>
</form>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-5 py-3 text-start">{{ __('ui.invoice_number') }}</th>
                    <th class="px-5 py-3 text-start">{{ __('ui.patient') }}</th>
                    <th class="px-5 py-3 text-start">{{ __('ui.date_time') }}</th>
                    <th class="px-5 py-3 text-start">{{ __('ui.total_amount') }}</th>
                    <th class="px-5 py-3 text-start">{{ __('ui.paid_amount') }}</th>
                    <th class="px-5 py-3 text-start">{{ __('ui.due_amount') }}</th>
                    <th class="px-5 py-3 text-start">{{ __('ui.status') }}</th>
                    <th class="px-5 py-3 text-start">{{ __('ui.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($invoices as $invoice)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-5 py-4 font-bold text-slate-800">{{ $invoice->invoice_number }}</td>
                        <td class="px-5 py-4"><div class="font-semibold">{{ $invoice->patient?->first_name }} {{ $invoice->patient?->last_name }}</div><div class="mt-0.5 text-xs text-slate-400">{{ $invoice->patient?->medical_record_number }}</div></td>
                        <td class="px-5 py-4 text-slate-600"><span data-medi-display-date="{{ $invoice->created_at?->format('Y-m-d') }}">{{ $invoice->created_at?->format('Y-m-d') }}</span></td>
                        <td class="px-5 py-4 font-semibold tabular-nums">{{ number_format((float)$invoice->total_amount,0) }} <span class="text-xs text-slate-400">{{ $invoice->currency }}</span></td>
                        <td class="px-5 py-4 tabular-nums">{{ number_format((float)$invoice->paid_amount,0) }}</td>
                        <td class="px-5 py-4 font-bold tabular-nums">{{ number_format((float)$invoice->due_amount,0) }}</td>
                        <td class="px-5 py-4"><span class="inline-flex items-center justify-center rounded-full px-3 py-1 text-xs font-bold {{ $invoice->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'cancelled' ? 'bg-rose-50 text-rose-700' : ($invoice->status === 'draft' ? 'bg-amber-50 text-amber-700' : 'bg-teal-50 text-teal-700')) }}">{{ __('ui.'.$invoice->status) }}</span></td>
                        <td class="px-5 py-4"><a class="font-bold text-teal-700 hover:underline" href="{{ route('invoices.show',$invoice->uuid) }}">{{ __('ui.view_details') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-14 text-center"><div class="font-bold text-slate-500">{{ __('ui.no_invoices_found') }}</div><div class="mt-1 text-xs text-slate-400">{{ __('ui.try_adjusting_filters') }}</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $invoices->links() }}</div>@endif
</div>
@endsection
