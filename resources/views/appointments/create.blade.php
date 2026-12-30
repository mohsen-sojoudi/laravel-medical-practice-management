@extends('layouts.app')
@section('title', __('ui.create_appointment'))
@section('page-title', __('ui.create_appointment'))
@section('content')
<div class="mb-5"><a href="{{ route('appointments.index') }}" class="text-sm font-bold text-teal-700">← {{ __('ui.back_to_appointments') }}</a><h2 class="mt-2 text-2xl font-black">{{ __('ui.create_appointment') }}</h2><p class="mt-1 text-sm text-slate-500">{{ __('ui.appointment_form_help') }}</p></div>
<form method="POST" action="{{ route('appointments.store') }}">@csrf @include('appointments._form') </form>
@endsection
