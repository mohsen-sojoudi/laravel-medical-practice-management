@extends('layouts.app')
@section('title', __('ui.create_patient'))
@section('page-title', __('ui.create_patient'))
@section('content')<div class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><h2 class="mb-6 text-xl font-black">{{ __('ui.patient_information') }}</h2><form method="POST" action="{{ route('patients.store') }}">@csrf @include('patients._form')</form></div>@endsection
