<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · {{ config('app.name', 'PharmaCare') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen grid place-items-center p-6">
    <div class="text-center max-w-md">
        <div class="grid place-items-center w-16 h-16 rounded-2xl bg-brand-500 text-white mx-auto mb-6">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h16"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 17v4"/><path d="M8 21h8"/></svg>
        </div>
        <p class="font-display text-7xl text-brand-900 leading-none">@yield('code')</p>
        <h1 class="font-display text-2xl text-brand-800 mt-3">@yield('message')</h1>
        <a href="{{ url('/') }}" class="btn btn-primary mt-6 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            {{ __('messages.nav.dashboard') }}
        </a>
    </div>
</body>
</html>
