<!DOCTYPE html>
@php($locale = app()->getLocale())
<html lang="{{ $locale }}" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>{{ __('ui.login') }} | MediDesk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-slate-50 px-4 text-slate-800">
    <main class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-8 text-center"><div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-teal-600 text-xl font-black text-white">M</div><h1 class="mt-4 text-2xl font-black">{{ __('ui.login_title') }}</h1><p class="mt-2 text-sm text-slate-500">{{ __('ui.app_subtitle') }}</p></div>
        <form method="POST" action="{{ route('language.switch') }}" class="mb-5 flex justify-center gap-2">@csrf<button name="locale" value="fa" class="rounded-lg border px-3 py-1.5 text-xs font-bold {{ $locale === 'fa' ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 text-slate-500' }}">FA</button><button name="locale" value="en" class="rounded-lg border px-3 py-1.5 text-xs font-bold {{ $locale === 'en' ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 text-slate-500' }}">EN</button></form>
        @if ($errors->any())<div class="mb-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">@csrf
            <label class="block text-sm font-bold">{{ __('ui.email') }}<input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 font-normal outline-none focus:border-teal-500"></label>
            <label class="block text-sm font-bold">{{ __('ui.password') }}<input name="password" type="password" required autocomplete="current-password" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 font-normal outline-none focus:border-teal-500"></label>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded"> {{ __('ui.remember_me') }}</label>
            <button class="w-full rounded-xl bg-teal-600 px-4 py-3 font-bold text-white hover:bg-teal-700">{{ __('ui.login') }}</button>
        </form>
    </main>
</body></html>