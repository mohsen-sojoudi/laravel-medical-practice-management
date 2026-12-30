@extends('layouts.app')

@section('title', __('ui.encounter_details'))
@section('page-title', __('ui.encounter_details'))

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('encounters.index') }}" class="text-sm font-bold text-teal-700">
            ← {{ __('ui.back_to_list') }}
        </a>

        @if ($encounter->status === 'open' && auth()->user()->can('clinical-encounters.complete'))
            <form method="POST" action="{{ route('encounters.complete', $encounter->uuid) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white">
                    {{ __('ui.complete_encounter') }}
                </button>
            </form>
        @endif
    </div>

    <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap justify-between gap-3">
            <div>
                <h2 class="text-xl font-black">
                    {{ $encounter->patient?->first_name }} {{ $encounter->patient?->last_name }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $encounter->patient?->medical_record_number }} · {{ $encounter->doctor?->user?->name }}
                </p>
            </div>
            <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-700">
                {{ __('ui.' . $encounter->status) }}
            </span>
        </div>
        <p class="mt-4 text-sm">{{ $encounter->summary ?: '—' }}</p>
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-4 font-black">{{ __('ui.clinical_note') }}</h3>

            @if ($encounter->note)
                <div class="mb-4 grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        'chief_complaint', 'history_of_present_illness', 'medical_history',
                        'surgical_history', 'family_history', 'social_history',
                        'current_medications', 'allergies', 'physical_examination',
                        'assessment', 'treatment_plan', 'follow_up_instructions',
                    ] as $field)
                        <div>
                            <div class="text-xs text-slate-400">{{ __('ui.' . $field) }}</div>
                            <p class="mt-1 whitespace-pre-line text-sm">{{ $encounter->note->$field ?: '—' }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($encounter->status === 'open' && auth()->user()->can('clinical-notes.manage'))
                <form method="POST" action="{{ route('encounters.note', $encounter->uuid) }}" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    @foreach ([
                        'chief_complaint', 'history_of_present_illness', 'medical_history',
                        'surgical_history', 'family_history', 'social_history',
                        'current_medications', 'allergies', 'physical_examination',
                        'assessment', 'treatment_plan', 'follow_up_instructions',
                    ] as $field)
                        <label class="text-xs font-bold">
                            {{ __('ui.' . $field) }}
                            <textarea name="{{ $field }}" rows="2" class="mt-1 w-full rounded-xl border border-slate-200 p-2 text-sm font-normal">{{ old($field, $encounter->note?->$field) }}</textarea>
                        </label>
                    @endforeach
                    <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white sm:col-span-2">
                        {{ __('ui.save_note') }}
                    </button>
                </form>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-4 font-black">{{ __('ui.vital_signs') }}</h3>

            @if ($encounter->vitalSigns->isNotEmpty())
                @foreach ($encounter->vitalSigns as $vital)
                    <div class="mb-3 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-sm">
                        @foreach ([
                            'temperature', 'heart_rate', 'respiratory_rate', 'systolic_bp',
                            'diastolic_bp', 'oxygen_saturation', 'height_cm', 'weight_kg', 'bmi',
                        ] as $field)
                            <div>
                                <span class="text-slate-400">{{ __('ui.' . $field) }}:</span>
                                <b>{{ $vital->$field ?? '—' }}</b>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            @else
                <p class="mb-3 text-sm text-slate-400">{{ __('ui.no_vitals') }}</p>
            @endif

            @if ($encounter->status === 'open' && auth()->user()->can('clinical-vitals.manage'))
                <form method="POST" action="{{ route('encounters.vitals', $encounter->uuid) }}" class="grid grid-cols-2 gap-2">
                    @csrf
                    @foreach ([
                        'temperature', 'heart_rate', 'respiratory_rate', 'systolic_bp',
                        'diastolic_bp', 'oxygen_saturation', 'height_cm', 'weight_kg',
                    ] as $field)
                        <label class="text-xs font-bold">
                            {{ __('ui.' . $field) }}
                            <input name="{{ $field }}" type="number" step="0.1" class="mt-1 w-full rounded-xl border border-slate-200 p-2 font-normal">
                        </label>
                    @endforeach
                    <button type="submit" class="col-span-2 rounded-xl bg-teal-600 px-3 py-2.5 text-sm font-bold text-white">
                        {{ __('ui.add_vitals') }}
                    </button>
                </form>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 xl:col-span-2">
            <h3 class="mb-4 font-black">{{ __('ui.diagnoses') }}</h3>

            @if ($encounter->diagnoses->isNotEmpty())
                @foreach ($encounter->diagnoses as $diagnosis)
                    <div class="mb-2 rounded-xl bg-slate-50 p-3 text-sm">
                        <b>{{ $diagnosis->description }}</b>
                        <span class="ms-2 text-xs text-slate-400">
                            {{ $diagnosis->code }} · {{ __('ui.' . $diagnosis->diagnosis_type) }}
                        </span>
                    </div>
                @endforeach
            @else
                <p class="mb-3 text-sm text-slate-400">{{ __('ui.no_diagnoses') }}</p>
            @endif

            @if ($encounter->status === 'open' && auth()->user()->can('clinical-diagnoses.manage'))
                <form method="POST" action="{{ route('encounters.diagnoses', $encounter->uuid) }}" class="grid gap-2 sm:grid-cols-4">
                    @csrf
                    <input name="description" required placeholder="{{ __('ui.diagnosis_description') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 sm:col-span-2">
                    <input name="code" placeholder="{{ __('ui.diagnosis_code') }}" class="rounded-xl border border-slate-200 px-3 py-2.5">
                    <select name="diagnosis_type" class="rounded-xl border border-slate-200 px-3 py-2.5">
                        <option value="primary">{{ __('ui.primary') }}</option>
                        <option value="secondary">{{ __('ui.secondary') }}</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white sm:col-span-4">
                        {{ __('ui.add_diagnosis') }}
                    </button>
                </form>
            @endif
        </section>
    </div>
@endsection
