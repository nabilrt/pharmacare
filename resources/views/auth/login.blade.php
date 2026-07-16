<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="{{ is_bangla() ? 'lang-bn' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('messages.auth.login') }} · {{ setting('pharmacy_name', 'PharmaCare') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
    <div class="min-h-screen grid lg:grid-cols-2">
        {{-- Brand panel --}}
        <div class="relative hidden lg:flex flex-col justify-between overflow-hidden p-12 text-cream-50"
             style="background:#172554;">
            {{-- botanical motif --}}
            <svg class="absolute -right-16 top-1/2 -translate-y-1/2 w-[520px] opacity-[0.08]" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1.2">
                <path d="M100 10 C100 60 100 90 100 190 M100 60 C70 55 55 70 45 95 M100 60 C130 55 145 70 155 95 M100 100 C74 96 60 110 52 132 M100 100 C126 96 140 110 148 132 M100 140 C80 138 70 150 64 168 M100 140 C120 138 130 150 136 168"/>
                <circle cx="100" cy="14" r="6"/>
            </svg>

            <div class="relative flex items-center gap-3">
                <div class="grid place-items-center w-11 h-11 rounded-xl bg-cream-50/10 ring-1 ring-cream-50/20">
                    <x-icon name="mortar" class="w-6 h-6 text-brand-200" />
                </div>
                <span class="font-display text-2xl tracking-tight">{{ setting('pharmacy_name', 'PharmaCare') }}</span>
            </div>

            <div class="relative">
                <p class="text-brand-200/90 text-sm font-medium tracking-wide uppercase mb-3">{{ __('messages.brand.tagline') }}</p>
                <h1 class="font-display text-4xl xl:text-5xl leading-tight text-cream-50 mb-5">
                    {{ is_bangla() ? 'সুশৃঙ্খল ফার্মেসি,' : 'A calmer counter,' }}<br>
                    <span class="text-brand-200">{{ is_bangla() ? 'নিখুঁত হিসাব।' : 'a healthier ledger.' }}</span>
                </h1>
                <p class="text-cream-200/80 max-w-md leading-relaxed">
                    {{ is_bangla()
                        ? '২১,০০০+ বাংলাদেশি ঔষধ, মজুদ, বিক্রয় ও মুনাফা — সব এক জায়গায়, দুই ভাষায়।'
                        : 'Over 21,000 Bangladeshi medicines, stock, sales and profit — all in one place, in two languages.' }}
                </p>
            </div>

            <div class="relative flex items-center gap-6 text-cream-200/70 text-sm">
                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-brand-300"></span>21,714 {{ __('messages.nav.medicines') }}</span>
                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-brand-300"></span>232 {{ __('messages.medicines.manufacturer') }}</span>
            </div>
        </div>

        {{-- Form panel --}}
        <div class="flex flex-col items-center justify-center p-6 sm:p-12 relative">
            <div class="absolute top-6 right-6">
                <x-lang-toggle />
            </div>

            <div class="w-full max-w-sm animate-rise">
                <div class="lg:hidden flex items-center gap-2 mb-8">
                    <div class="grid place-items-center w-10 h-10 rounded-xl bg-brand-500 text-white">
                        <x-icon name="mortar" class="w-5 h-5" />
                    </div>
                    <span class="font-display text-xl text-brand-800">{{ setting('pharmacy_name', 'PharmaCare') }}</span>
                </div>

                <h2 class="font-display text-3xl text-brand-900 mb-1">{{ __('messages.auth.login_title') }}</h2>
                <p class="text-brand-600/70 mb-8">{{ __('messages.auth.login_subtitle') }}</p>

                @if (session('status'))
                    <div class="badge badge-green mb-4">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-5"
                      x-data="{ loading: false }" @submit="loading = true">
                    @csrf
                    <div>
                        <label class="label" for="email">{{ __('messages.auth.email') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}"
                               class="field" autofocus autocomplete="username"
                               placeholder="admin@pharmacare.test">
                        @error('email')
                            <p class="mt-1.5 text-sm text-clay-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="label" for="password">{{ __('messages.auth.password') }}</label>
                        <div x-data="{ show: false }" class="relative">
                            <input id="password" name="password" :type="show ? 'text' : 'password'"
                                   class="field pr-11" autocomplete="current-password" placeholder="••••••••">
                            <button type="button" @click="show = !show"
                                    class="absolute inset-y-0 right-0 px-3 text-brand-400 hover:text-brand-600">
                                <x-icon x-show="!show" name="eye" class="w-5 h-5" />
                                <x-icon x-show="show" name="eye-off" class="w-5 h-5" x-cloak />
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm text-brand-700 cursor-pointer select-none">
                            <input type="checkbox" name="remember"
                                   class="rounded border-cream-400 text-brand-500 focus:ring-brand-400">
                            {{ __('messages.auth.remember') }}
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-full" :disabled="loading">
                        <span x-show="!loading">{{ __('messages.auth.sign_in') }}</span>
                        <span x-show="loading" x-cloak>{{ __('messages.auth.signing_in') }}</span>
                        <x-icon name="arrow-right" class="w-4 h-4" x-show="!loading" />
                    </button>
                </form>

                {{-- Demo accounts --}}
                <div class="mt-8 pt-6 border-t border-cream-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-500/60 mb-3">{{ __('messages.auth.demo_accounts') }}</p>
                    <div class="grid gap-2 text-sm">
                        @foreach ([
                            ['admin@pharmacare.test', 'roles.admin'],
                            ['pharmacist@pharmacare.test', 'roles.pharmacist'],
                            ['cashier@pharmacare.test', 'roles.cashier'],
                        ] as [$mail, $roleKey])
                            <button type="button"
                                    onclick="document.getElementById('email').value='{{ $mail }}';document.getElementById('password').value='password';"
                                    class="flex items-center justify-between px-3 py-2 rounded-lg bg-cream-50 hover:bg-cream-100 border border-cream-200 text-left transition">
                                <span class="font-numeric text-brand-800">{{ $mail }}</span>
                                <span class="badge badge-amber">{{ __($roleKey) }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="text-xs text-brand-500/50 mt-2">{{ is_bangla() ? 'পাসওয়ার্ড:' : 'Password:' }} <span class="font-numeric">password</span></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
