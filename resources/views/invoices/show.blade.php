@extends('layouts.app')
@section('title', __('ui.invoice_details'))
@section('page-title', __('ui.invoice_details'))
@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('invoices.index') }}" class="text-sm font-bold text-teal-700 hover:underline">← {{ __('ui.back_to_list') }}</a>
    <div class="flex flex-wrap items-center gap-2">
        @if($invoice->status === 'draft' && auth()->user()->can('invoices.issue'))
            <form method="POST" action="{{ route('invoices.issue',$invoice->uuid) }}">@csrf @method('PATCH')<button class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-700">{{ __('ui.issue_invoice') }}</button></form>
        @endif
        @if(in_array($invoice->status,['draft','issued'],true) && auth()->user()->can('invoices.cancel'))
            <form method="POST" action="{{ route('invoices.cancel',$invoice->uuid) }}" class="flex flex-wrap gap-2">@csrf @method('PATCH')<input name="reason" required minlength="3" placeholder="{{ __('ui.cancellation_reason') }}" class="w-44 rounded-xl border border-slate-200 px-3 py-2 text-xs"><button class="rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50">{{ __('ui.cancel_invoice') }}</button></form>
        @endif
    </div>
</div>

<div class="space-y-5">
    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"><b>{{ __('ui.form_has_errors') }}</b><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div><div class="text-xs font-semibold text-slate-400">{{ __('ui.invoice_number') }}</div><div class="mt-1 text-sm font-bold text-slate-600">{{ $invoice->invoice_number }}</div><h2 class="mt-3 text-2xl font-black">{{ $invoice->patient?->first_name }} {{ $invoice->patient?->last_name }}</h2><div class="mt-1 text-xs text-slate-400">{{ $invoice->patient?->medical_record_number }}</div></div>
            <span class="inline-flex items-center justify-center rounded-full px-3 py-1.5 text-xs font-bold {{ $invoice->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'cancelled' ? 'bg-rose-50 text-rose-700' : ($invoice->status === 'draft' ? 'bg-amber-50 text-amber-700' : 'bg-teal-50 text-teal-700')) }}">{{ __('ui.'.$invoice->status) }}</span>
        </div>
        <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-4">
            <div><dt class="text-xs text-slate-400">{{ __('ui.invoice_date') }}</dt><dd class="mt-1 text-sm font-semibold"><span data-medi-display-date="{{ $invoice->created_at?->format('Y-m-d') }}">{{ $invoice->created_at?->format('Y-m-d') }}</span></dd></div>
            <div><dt class="text-xs text-slate-400">{{ __('ui.issued_date') }}</dt><dd class="mt-1 text-sm font-semibold">@if($invoice->issued_date)<span data-medi-display-date="{{ $invoice->issued_date->format('Y-m-d') }}">{{ $invoice->issued_date->format('Y-m-d') }}</span>@else—@endif</dd></div>
            <div><dt class="text-xs text-slate-400">{{ __('ui.due_date') }}</dt><dd class="mt-1 text-sm font-semibold">@if($invoice->due_date)<span data-medi-display-date="{{ $invoice->due_date->format('Y-m-d') }}">{{ $invoice->due_date->format('Y-m-d') }}</span>@else—@endif</dd></div>
            <div><dt class="text-xs text-slate-400">{{ __('ui.currency') }}</dt><dd class="mt-1 text-sm font-semibold">{{ $invoice->currency }}</dd></div>
        </dl>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-black">{{ __('ui.invoice_items') }}</h3></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[680px] text-sm"><thead class="bg-slate-50 text-xs text-slate-500"><tr><th class="p-3 text-start">{{ __('ui.description') }}</th><th class="p-3 text-start">{{ __('ui.quantity') }}</th><th class="p-3 text-start">{{ __('ui.unit_price') }}</th><th class="p-3 text-start">{{ __('ui.discount_amount') }}</th><th class="p-3 text-start">{{ __('ui.tax_amount') }}</th><th class="p-3 text-start">{{ __('ui.total_amount') }}</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse($invoice->items as $item)<tr><td class="p-3 font-semibold">{{ $item->description }}</td><td class="p-3 tabular-nums">{{ $item->quantity }}</td><td class="p-3 tabular-nums">{{ number_format((float)$item->unit_price,0) }}</td><td class="p-3 tabular-nums">{{ number_format((float)$item->discount_amount,0) }}</td><td class="p-3 tabular-nums">{{ number_format((float)$item->tax_amount,0) }}</td><td class="p-3 font-bold tabular-nums">{{ number_format((float)$item->total_amount,0) }}</td></tr>@empty<tr><td colspan="6" class="p-8 text-center text-slate-400">{{ __('ui.no_invoice_items') }}</td></tr>@endforelse</tbody></table></div>
    </section>

    <section class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="text-xs text-slate-500">{{ __('ui.total_amount') }}</div><b class="mt-2 block text-xl tabular-nums">{{ number_format((float)$invoice->total_amount,0) }} <span class="text-xs text-slate-400">{{ $invoice->currency }}</span></b></div>
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4"><div class="text-xs text-emerald-700">{{ __('ui.paid_amount') }}</div><b class="mt-2 block text-xl tabular-nums text-emerald-800">{{ number_format((float)$invoice->paid_amount,0) }} <span class="text-xs">{{ $invoice->currency }}</span></b></div>
        <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4"><div class="text-xs text-amber-700">{{ __('ui.due_amount') }}</div><b class="mt-2 block text-xl tabular-nums text-amber-800">{{ number_format((float)$invoice->due_amount,0) }} <span class="text-xs">{{ $invoice->currency }}</span></b></div>
    </section>

    @if(in_array($invoice->status,['issued','partially_paid'],true) && auth()->user()->can('payments.create'))
        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h3 class="mb-4 font-black">{{ __('ui.record_payment') }}</h3>
            <form method="POST" action="{{ route('invoices.payment',$invoice->uuid) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">@csrf
                <label class="text-xs font-bold">{{ __('ui.amount') }} *<input type="number" name="amount" min="0.01" max="{{ $invoice->due_amount }}" step="0.01" required class="mt-1.5 w-full rounded-xl border border-slate-200 p-2.5 text-sm font-normal"></label>
                <label class="text-xs font-bold">{{ __('ui.payment_method') }}<select name="payment_method" class="mt-1.5 w-full rounded-xl border border-slate-200 p-2.5 text-sm font-normal">@foreach(['cash','card','bank_transfer','online','other'] as $method)<option value="{{ $method }}">{{ __('ui.'.$method) }}</option>@endforeach</select></label>
                <label class="text-xs font-bold">{{ __('ui.transaction_reference') }}<input name="transaction_reference" class="mt-1.5 w-full rounded-xl border border-slate-200 p-2.5 text-sm font-normal"></label>
                <label class="text-xs font-bold">{{ __('ui.notes') }}<input name="notes" class="mt-1.5 w-full rounded-xl border border-slate-200 p-2.5 text-sm font-normal"></label>
                <button class="rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-700 sm:col-span-2 lg:col-span-4">{{ __('ui.save_payment') }}</button>
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        <h3 class="mb-3 font-black">{{ __('ui.payment_history') }}</h3>
        @forelse($invoice->payments as $payment)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 py-3 text-sm">
                <div><div class="font-semibold">{{ __('ui.'.$payment->payment_method) }} · {{ $payment->transaction_reference ?: '—' }}</div><div class="mt-1 text-xs text-slate-400">@if($payment->paid_at)<span data-medi-display-date="{{ $payment->paid_at->format('Y-m-d') }}">{{ $payment->paid_at->format('Y-m-d') }}</span> · {{ $payment->paid_at->format('H:i') }}@endif</div></div>
                <b class="tabular-nums">{{ number_format((float)$payment->amount,0) }} {{ $payment->currency }}</b>
            </div>
        @empty
            <p class="border-t border-slate-100 pt-4 text-sm text-slate-400">{{ __('ui.no_payments') }}</p>
        @endforelse
    </section>

    @if($invoice->notes)<section class="rounded-2xl border border-slate-200 bg-white p-5"><h3 class="mb-2 text-sm font-black">{{ __('ui.notes') }}</h3><p class="whitespace-pre-line text-sm text-slate-600">{{ $invoice->notes }}</p></section>@endif
    @if($invoice->status === 'cancelled' && $invoice->cancellation_reason)<section class="rounded-2xl border border-rose-200 bg-rose-50 p-5"><h3 class="mb-2 text-sm font-black text-rose-800">{{ __('ui.cancellation_reason') }}</h3><p class="text-sm text-rose-700">{{ $invoice->cancellation_reason }}</p></section>@endif
</div>
@endsection
