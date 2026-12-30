<!DOCTYPE html>
@php
    $locale = app()->getLocale();
    $branding = app(\App\Services\PracticeSettingsService::class)->settings()['branding'];
    $practiceName = $locale === 'fa' ? ($branding['practice_name_fa'] ?: '') : ($branding['practice_name_en'] ?: '');
    $doctorName = $locale === 'fa' ? ($branding['doctor_name_fa'] ?: '') : ($branding['doctor_name_en'] ?: '');
    $brandSubtitle = $locale === 'fa' ? $branding['subtitle_fa'] : $branding['subtitle_en'];
@endphp
<html lang="{{ $locale }}" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('ui.app_name')) | {{ $brandSubtitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
<div class="min-h-screen">
    <div x-cloak x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-950/40 lg:hidden"></div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '{{ $locale === 'fa' ? 'translate-x-full' : '-translate-x-full' }}'"
        class="fixed inset-y-0 {{ $locale === 'fa' ? 'right-0 border-l' : 'left-0 border-r' }} z-40 flex w-72 flex-col border-slate-200 bg-white pt-3 transition-transform duration-200 lg:translate-x-0">
        <div class="flex h-20 shrink-0 items-center gap-3 border-b border-slate-100 px-6">
            <div class="grid h-11 w-11 place-items-center rounded-2xl bg-teal-600 text-lg font-black text-white">M</div>
            <div><div class="text-lg font-extrabold tracking-tight">MediDesk</div>
                @if($practiceName)<div class="mt-0.5 text-xs font-semibold text-slate-600">{{ $practiceName }}</div>@endif
                @if($doctorName)<div class="mt-0.5 text-[11px] text-slate-400">{{ $doctorName }}</div>@endif
                <div class="mt-0.5 text-[11px] text-slate-400">{{ $brandSubtitle }}</div></div>
            <button @click="sidebarOpen = false" class="{{ $locale === 'fa' ? 'mr-auto' : 'ml-auto' }} rounded-lg p-2 text-slate-400 hover:bg-slate-100 lg:hidden" aria-label="Close menu">✕</button>
        </div>

        <div class="flex-1 overflow-y-auto px-4 py-6">
            <div class="mb-3 px-3 text-[11px] font-bold tracking-wider text-slate-400">{{ __('ui.main_menu') }}</div>
            <nav class="space-y-1.5">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'nav-active' : 'nav-link' }}"><span>▦</span>{{ __('ui.dashboard') }}</a>
                <a href="{{ url('/appointments') }}" class="{{ request()->is('appointments*') ? 'nav-active' : 'nav-link' }}"><span>▣</span>{{ __('ui.appointments') }}</a>
                <a href="{{ url('/patients') }}" class="{{ request()->is('patients*') ? 'nav-active' : 'nav-link' }}"><span>♙</span>{{ __('ui.patients') }}</a>
                <a href="{{ url('/clinical-encounters') }}" class="{{ request()->is('clinical-encounters*') ? 'nav-active' : 'nav-link' }}"><span>♡</span>{{ __('ui.clinical_records') }}</a>
                <a href="{{ url('/prescriptions') }}" class="{{ request()->is('prescriptions*') ? 'nav-active' : 'nav-link' }}"><span>⚕</span>{{ __('ui.prescriptions') }}</a>
                <a href="{{ url('/invoices') }}" class="{{ request()->is('invoices*') ? 'nav-active' : 'nav-link' }}"><span>▤</span>{{ __('ui.finance') }}</a>
            </nav>

            <div class="mb-3 mt-8 px-3 text-[11px] font-bold tracking-wider text-slate-400">{{ __('ui.practice_management') }}</div>
            <nav class="space-y-1.5">
                <a href="{{ url('/doctors') }}" class="{{ request()->is('doctors*') ? 'nav-active' : 'nav-link' }}"><span>♧</span>{{ __('ui.doctors_schedule') }}</a>
                <a href="{{ url('/service-management/services') }}" class="{{ request()->is('service-management*') ? 'nav-active' : 'nav-link' }}"><span>◇</span>{{ __('ui.services') }}</a>
                <a href="{{ url('/drugs') }}" class="{{ request()->is('drugs*') ? 'nav-active' : 'nav-link' }}"><span>✚</span>{{ __('ui.drugs') }}</a>
                <a href="{{ url('/rooms') }}" class="{{ request()->is('rooms*') ? 'nav-active' : 'nav-link' }}"><span>▣</span>{{ __('ui.rooms') }}</a>
                <a href="{{ url('/users') }}" class="{{ request()->is('users*') ? 'nav-active' : 'nav-link' }}"><span>♙</span>{{ __('ui.users') }}</a>
                <a href="{{ url('/reports') }}" class="{{ request()->is('reports*') ? 'nav-active' : 'nav-link' }}"><span>▥</span>{{ __('ui.reports') }}</a>
                @can('settings.manage')
                <a href="{{ route('settings.branding.edit') }}" class="{{ request()->routeIs('settings.branding.*') ? 'nav-active' : 'nav-link' }}"><span>⚙</span>{{ __('ui.branding_settings') }}</a>
                @endcan
            </nav>
        </div>

        <div class="shrink-0 border-t border-slate-100 p-4">
            <div class="flex items-center justify-between rounded-xl bg-slate-50 p-3">
                <div class="min-w-0"><div class="truncate text-sm font-bold">{{ auth()->user()->name }}</div><div class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</div></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded-lg px-2 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50">{{ __('ui.logout') }}</button></form>
            </div>
        </div>
    </aside>

    <main class="min-h-screen {{ $locale === 'fa' ? 'lg:mr-72' : 'lg:ml-72' }}">
        <header class="sticky top-0 z-20 flex min-h-20 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur md:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button @click="sidebarOpen = true" class="rounded-xl border border-slate-200 p-2.5 lg:hidden" aria-label="Open menu">☰</button>
                <div class="min-w-0"><div class="text-sm text-slate-400">{{ __('ui.admin_panel') }}</div><h1 class="truncate text-lg font-extrabold">@yield('page-title', __('ui.dashboard'))</h1></div>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <form method="POST" action="{{ route('language.switch') }}" class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1" aria-label="Language selector">
                    @csrf
                    <button type="submit" name="locale" value="fa" lang="fa" class="rounded-lg px-3 py-2 text-xs font-extrabold transition {{ $locale === 'fa' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">FA</button>
                    <button type="submit" name="locale" value="en" lang="en" class="rounded-lg px-3 py-2 text-xs font-extrabold transition {{ $locale === 'en' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">EN</button>
                </form>
                <div class="hidden text-end sm:block"><div class="text-sm font-bold">{{ __('ui.practice_manager') }}</div><div class="text-xs text-slate-400">{{ __('ui.system_admin') }}</div></div>
                <div class="grid h-10 w-10 place-items-center rounded-full bg-teal-50 font-bold text-teal-700">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
            </div>
        </header>

        <div class="mx-auto w-full max-w-none px-4 py-7 md:px-8">@yield('content')</div>
        <footer class="px-8 pb-6 text-center text-xs text-slate-400">MediDesk · {{ $brandSubtitle }}</footer>
    </main>
</div>
</body>
</html>
