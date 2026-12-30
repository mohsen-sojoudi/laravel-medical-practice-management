@php
    $editing = isset($appointment);
    $startValue = old('starts_at', $editing ? $appointment->starts_at?->format('Y-m-d\TH:i') : now()->addHour()->startOfHour()->format('Y-m-d\TH:i'));
    $endValue = old('ends_at', $editing ? $appointment->ends_at?->format('Y-m-d\TH:i') : now()->addHours(2)->startOfHour()->format('Y-m-d\TH:i'));
@endphp
@if ($errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
        <div class="mb-2 font-bold">{{ __('ui.form_has_errors') }}</div>
        <ul class="list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
<div class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 md:grid-cols-2">
    <label class="block text-sm font-semibold">{{ __('ui.patient') }} *
        <select name="patient_id" required class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm">
            <option value="">{{ __('ui.select_patient') }}</option>
            @foreach($patients as $patient)
                <option value="{{ $patient->id }}" @selected(old('patient_id', $appointment->patient_id ?? '') == $patient->id)>{{ $patient->first_name }} {{ $patient->last_name }} · {{ $patient->medical_record_number }}</option>
            @endforeach
        </select>
        @error('patient_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm font-semibold">{{ __('ui.doctor') }} *
        <select name="doctor_id" required class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm">
            <option value="">{{ __('ui.select_doctor') }}</option>
            @foreach($doctors as $doctor)
                <option value="{{ $doctor->id }}" @selected(old('doctor_id', $appointment->doctor_id ?? '') == $doctor->id)>{{ $doctor->user?->name }}{{ $doctor->professional_title ? ' · '.$doctor->professional_title : '' }}</option>
            @endforeach
        </select>
        @error('doctor_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm font-semibold">{{ __('ui.service') }} *
        <select name="service_id" required class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm">
            <option value="">{{ __('ui.select_service') }}</option>
            @foreach($services as $service)
                <option value="{{ $service->id }}" @selected(old('service_id', $appointment->service_id ?? '') == $service->id)>{{ $service->name }} · {{ number_format((float)$service->default_price, 0) }} {{ $service->currency }} · {{ $service->default_duration }} {{ __('ui.minutes') }}</option>
            @endforeach
        </select>
        @error('service_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm font-semibold">{{ __('ui.room') }} *
        <select name="room_id" required class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm">
            <option value="">{{ __('ui.select_room') }}</option>
            @foreach($rooms as $room)
                <option value="{{ $room->id }}" @selected(old('room_id', $appointment->room_id ?? '') == $room->id)>{{ $room->name }} ({{ $room->code }})</option>
            @endforeach
        </select>
        @error('room_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm font-semibold">{{ __('ui.starts_at') }} *
        <div class="mt-2 grid grid-cols-[1fr_7rem] gap-2" data-medi-datetime>
            <input type="hidden" name="starts_at" value="{{ $startValue }}" data-medi-datetime-value>
            <input type="text" value="" readonly data-medi-date-picker placeholder="{{ __('ui.select_date') }}" class="min-w-0 rounded-xl border border-slate-200 px-3 py-3 text-sm" aria-label="{{ __('ui.starts_at') }}">
            <input type="time" value="{{ substr($startValue, 11, 5) }}" data-medi-time required class="rounded-xl border border-slate-200 px-2 py-3 text-sm" aria-label="{{ __('ui.time') }}">
        </div>
        @error('starts_at')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm font-semibold">{{ __('ui.ends_at') }} *
        <div class="mt-2 grid grid-cols-[1fr_7rem] gap-2" data-medi-datetime>
            <input type="hidden" name="ends_at" value="{{ $endValue }}" data-medi-datetime-value>
            <input type="text" value="" readonly data-medi-date-picker placeholder="{{ __('ui.select_date') }}" class="min-w-0 rounded-xl border border-slate-200 px-3 py-3 text-sm" aria-label="{{ __('ui.ends_at') }}">
            <input type="time" value="{{ substr($endValue, 11, 5) }}" data-medi-time required class="rounded-xl border border-slate-200 px-2 py-3 text-sm" aria-label="{{ __('ui.time') }}">
        </div>
        @error('ends_at')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm font-semibold md:col-span-2">{{ __('ui.reason') }}
        <textarea name="reason" rows="2" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm">{{ old('reason', $appointment->reason ?? '') }}</textarea>
        @error('reason')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm font-semibold md:col-span-2">{{ __('ui.internal_notes') }}
        <textarea name="internal_notes" rows="2" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm">{{ old('internal_notes', $appointment->internal_notes ?? '') }}</textarea>
        @error('internal_notes')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </label>
</div>
<div class="mt-5 flex flex-wrap gap-3">
    <button class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white hover:bg-teal-700">{{ $editing ? __('ui.save_changes') : __('ui.create_appointment') }}</button>
    <a href="{{ $editing ? route('appointments.show', $appointment->uuid) : route('appointments.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-600">{{ __('ui.cancel') }}</a>
</div>
