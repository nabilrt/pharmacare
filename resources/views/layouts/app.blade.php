<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="{{ is_bangla() ? 'lang-bn' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('messages.nav.dashboard')) · {{ setting('pharmacy_name', 'PharmaCare') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body class="min-h-screen antialiased text-brand-950"
      x-data="{ sidebarOpen: false }">

    <div class="flex min-h-screen">
        {{-- Sidebar --}}
        @include('partials.sidebar')

        {{-- Backdrop (mobile) --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
             class="fixed inset-0 z-30 bg-brand-950/40 backdrop-blur-sm lg:hidden"
             x-transition.opacity></div>

        {{-- Main --}}
        <div class="flex-1 min-w-0 flex flex-col lg:pl-72">
            @include('partials.topbar')

            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6">
                @include('partials.flash')
                @yield('content')
            </main>

            <footer class="px-6 py-5 text-center text-xs text-brand-500/50 border-t border-cream-200">
                {{ setting('pharmacy_name', 'PharmaCare') }} · {{ __('messages.brand.tagline') }}
                <span class="mx-1">·</span> © {{ now()->year }}
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
