@extends('layouts.app')
@section('title', __('ui.create_invoice'))
@section('page-title', __('ui.create_invoice'))
@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><p class="text-sm text-slate-500">{{ __('ui.finance_description') }}</p><h2 class="mt-1 text-2xl font-black">{{ __('ui.invoice_information') }}</h2></div>
        <a href="{{ route('invoices.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">{{ __('ui.back_to_list') }}</a>
    </div>
    <form method="POST" action="{{ route('invoices.store') }}" x-data="{items:[{}],add(){this.items.push({})},remove(i){if(this.items.length>1)this.items.splice(i,1)}}" class="space-y-5">
        @csrf
        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h3 class="mb-4 font-black">{{ __('ui.invoice_information') }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-semibold">{{ __('ui.patient') }} *
                    <select name="patient_id" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal"><option value="">{{ __('ui.select_patient') }}</option>@foreach($patients as $patient)<option value="{{ $patient->id }}" @selected(old('patient_id')==$patient->id)>{{ $patient->medical_record_number }} — {{ $patient->first_name }} {{ $patient->last_name }}</option>@endforeach</select>
                </label>
                <label class="text-sm font-semibold">{{ __('ui.currency') }}
                    <select name="currency" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal">@foreach(['IRR','USD','EUR'] as $currency)<option value="{{ $currency }}" @selected(old('currency','IRR')===$currency)>{{ $currency }}</option>@endforeach</select>
                </label>
                <label class="text-sm font-semibold">{{ __('ui.related_encounter') }}
                    <select name="clinical_encounter_id" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal"><option value="">{{ __('ui.none') }}</option>@foreach($encounters as $encounter)<option value="{{ $encounter->id }}" @selected(old('clinical_encounter_id')==$encounter->id)>#{{ $encounter->id }} — {{ $encounter->patient?->first_name }} {{ $encounter->patient?->last_name }}</option>@endforeach</select>
                </label>
                <label class="text-sm font-semibold">{{ __('ui.related_appointment') }}
                    <select name="appointment_id" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 font-normal"><option value="">{{ __('ui.none') }}</option>@foreach($appointments as $appointment)<option value="{{ $appointment->id }}" @selected(old('appointment_id')==$appointment->id)>#{{ $appointment->id }} — {{ $appointment->patient?->first_name }} {{ $appointment->patient?->last_name }}</option>@endforeach</select>
                </label>
                <label class="text-sm font-semibold">{{ __('ui.due_date') }}
                    <input type="text" readonly data-medi-date-picker placeholder="{{ __('ui.select_date') }}" class="mt-1.5 w-full cursor-pointer rounded-xl border border-slate-200 px-3 py-3 font-normal">
                    <input type="hidden" data-medi-date-value name="due_date" value="{{ old('due_date') }}">
                </label>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><h3 class="font-black">{{ __('ui.invoice_items') }}</h3><button type="button" @click="add()" class="rounded-xl border border-teal-200 px-3 py-2 text-xs font-bold text-teal-700 hover:bg-teal-50">+ {{ __('ui.add_item') }}</button></div>
            <template x-for="(item,index) in items" :key="index">
                <div class="mb-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="mb-3 flex items-center justify-between"><b class="text-sm" x-text="`{{ __('ui.invoice_item') }} #${index+1}`"></b><button type="button" @click="remove(index)" class="text-xs font-bold text-rose-600" x-show="items.length>1">{{ __('ui.remove') }}</button></div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="text-xs font-bold lg:col-span-2">{{ __('ui.description') }} *<input required :name="`items[${index}][description]`" class="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-sm font-normal"></label>
                        <label class="text-xs font-bold">{{ __('ui.item_type') }}<select :name="`items[${index}][item_type]`" class="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-sm font-normal"><option value="service">{{ __('ui.service') }}</option><option value="consultation">{{ __('ui.consultation') }}</option><option value="product">{{ __('ui.product') }}</option><option value="other">{{ __('ui.other') }}</option></select></label>
                        <label class="text-xs font-bold">{{ __('ui.quantity') }} *<input type="number" min="0.01" step="0.01" value="1" required :name="`items[${index}][quantity]`" class="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-sm font-normal"></label>
                        <label class="text-xs font-bold">{{ __('ui.unit_price') }} *<input type="number" min="0" step="0.01" required :name="`items[${index}][unit_price]`" class="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-sm font-normal"></label>
                        <label class="text-xs font-bold">{{ __('ui.discount_amount') }}<input type="number" min="0" step="0.01" value="0" :name="`items[${index}][discount_amount]`" class="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-sm font-normal"></label>
                        <label class="text-xs font-bold">{{ __('ui.tax_amount') }}<input type="number" min="0" step="0.01" value="0" :name="`items[${index}][tax_amount]`" class="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-sm font-normal"></label>
                    </div>
                </div>
            </template>
            <label class="mt-4 block text-sm font-semibold">{{ __('ui.notes') }}<textarea name="notes" rows="3" class="mt-1.5 w-full rounded-xl border border-slate-200 p-3 font-normal">{{ old('notes') }}</textarea></label>
        </section>

        @if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"><b>{{ __('ui.form_has_errors') }}</b><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="flex flex-wrap gap-2"><button class="rounded-xl bg-teal-600 px-6 py-3 text-sm font-bold text-white hover:bg-teal-700">{{ __('ui.save_draft') }}</button><a href="{{ route('invoices.index') }}" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-bold text-slate-600">{{ __('ui.cancel') }}</a></div>
    </form>
</div>
@endsection
