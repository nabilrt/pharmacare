<header class="sticky top-0 z-20 bg-cream-50/85 backdrop-blur-md border-b border-cream-200">
    <div class="flex items-center gap-3 h-16 px-4 sm:px-6 lg:px-8">
        {{-- Mobile menu --}}
        <button @click="sidebarOpen = true" class="lg:hidden grid place-items-center w-10 h-10 rounded-lg text-brand-700 hover:bg-cream-100">
            <x-icon name="menu" />
        </button>

        {{-- Page heading --}}
        <div class="min-w-0">
            <h1 class="font-display text-xl sm:text-2xl text-brand-900 truncate leading-tight">@yield('heading', __('messages.nav.dashboard'))</h1>
        </div>

        <div class="flex-1"></div>

        {{-- Quick POS (cashier/admin) --}}
        @role('admin,cashier')
            @if (\Illuminate\Support\Facades\Route::has('pos'))
                <a href="{{ route('pos') }}" class="btn btn-primary btn-sm hidden sm:inline-flex">
                    <x-icon name="scan" class="w-4 h-4" /> {{ __('messages.dashboard.new_sale') }}
                </a>
            @endif
        @endrole

        {{-- Language --}}
        <x-lang-toggle />
    </div>
</header>
