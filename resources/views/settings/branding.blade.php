@extends('layouts.app')
@section('title', __('ui.branding_settings'))
@section('page-title', __('ui.branding_settings'))
@section('content')
<div class="mb-6">
    <p class="text-sm text-slate-500">{{ __('ui.branding_settings_help') }}</p>
    <h2 class="mt-1 text-2xl font-black">{{ __('ui.branding_settings') }}</h2>
</div>
@if(session('success'))
    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
        <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
<form method="POST" action="{{ route('settings.branding.update') }}" class="space-y-5">
    @csrf
    @method('PUT')
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="font-extrabold">{{ __('ui.practice_identity') }}</h3>
        <p class="mt-1 text-xs text-slate-500">{{ __('ui.practice_identity_help') }}</p>
        <div class="mt-5 grid gap-5 md:grid-cols-2">
            <label class="block text-sm font-semibold">{{ __('ui.practice_name_fa') }}
                <input name="practice_name_fa" dir="rtl" value="{{ old('practice_name_fa', $branding['practice_name_fa']) }}" maxlength="150" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm font-normal" placeholder="مثلاً مطب دکتر محمدی">
            </label>
            <label class="block text-sm font-semibold">{{ __('ui.practice_name_en') }}
                <input name="practice_name_en" dir="ltr" value="{{ old('practice_name_en', $branding['practice_name_en']) }}" maxlength="150" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm font-normal" placeholder="e.g. Dr. Mohammadi Clinic">
            </label>
            <label class="block text-sm font-semibold">{{ __('ui.doctor_name_fa') }}
                <input name="doctor_name_fa" dir="rtl" value="{{ old('doctor_name_fa', $branding['doctor_name_fa']) }}" maxlength="150" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm font-normal" placeholder="مثلاً دکتر محمدی">
            </label>
            <label class="block text-sm font-semibold">{{ __('ui.doctor_name_en') }}
                <input name="doctor_name_en" dir="ltr" value="{{ old('doctor_name_en', $branding['doctor_name_en']) }}" maxlength="150" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm font-normal" placeholder="e.g. Dr. Mohammadi">
            </label>
        </div>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="font-extrabold">{{ __('ui.brand_subtitle') }}</h3>
        <div class="mt-5 grid gap-5 md:grid-cols-2">
            <label class="block text-sm font-semibold">{{ __('ui.subtitle_fa') }}
                <input name="subtitle_fa" required dir="rtl" value="{{ old('subtitle_fa', $branding['subtitle_fa']) }}" maxlength="150" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm font-normal">
            </label>
            <label class="block text-sm font-semibold">{{ __('ui.subtitle_en') }}
                <input name="subtitle_en" required dir="ltr" value="{{ old('subtitle_en', $branding['subtitle_en']) }}" maxlength="150" class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm font-normal">
            </label>
        </div>
    </section>
    <div class="flex flex-wrap gap-3">
        <button class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-bold text-white hover:bg-teal-700">{{ __('ui.save_changes') }}</button>
        <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-600">{{ __('ui.cancel') }}</a>
    </div>
</form>
@endsection
