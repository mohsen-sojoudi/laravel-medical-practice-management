@extends('layouts.app')
@section('title', __('ui.edit_appointment'))
@section('page-title', __('ui.edit_appointment'))
@section('content')
<div class="mb-5"><a href="{{ route('appointments.show',$appointment->uuid) }}" class="text-sm font-bold text-teal-700">← {{ __('ui.back_to_appointment') }}</a><h2 class="mt-2 text-2xl font-black">{{ __('ui.edit_appointment') }}</h2></div>
<form method="POST" action="{{ route('appointments.update',$appointment->uuid) }}">@csrf @method('PUT') @include('appointments._form') </form>
@endsection
