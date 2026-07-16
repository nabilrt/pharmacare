@php
    // section => [ [labelKey, routeName, icon, activePattern, roles[]], ... ]
    $nav = [
        'nav.main' => [
            ['nav.dashboard', 'dashboard', 'dashboard', 'dashboard', []],
            ['nav.pos', 'pos', 'scan', 'pos', ['admin', 'cashier']],
        ],
        'nav.catalog' => [
            ['nav.medicines', 'medicines.index', 'pill', 'medicines.*', []],
            ['nav.inventory', 'inventory.index', 'box', 'inventory.*', ['admin', 'pharmacist']],
        ],
        'nav.operations' => [
            ['nav.sales', 'sales.index', 'receipt', 'sales.*', []],
            ['nav.purchases', 'purchases.index', 'truck', 'purchases.*', ['admin', 'pharmacist']],
            ['nav.reports', 'reports.index', 'chart', 'reports.*', ['admin', 'pharmacist']],
        ],
        'nav.people' => [
            ['nav.suppliers', 'suppliers.index', 'building', 'suppliers.*', ['admin', 'pharmacist']],
            ['nav.customers', 'customers.index', 'users', 'customers.*', []],
        ],
        'nav.system' => [
            ['nav.users', 'users.index', 'user', 'users.*', ['admin']],
            ['nav.activity', 'activity.index', 'activity', 'activity.*', ['admin']],
            ['nav.settings', 'settings.edit', 'settings', 'settings.*', ['admin']],
        ],
    ];
    $user = auth()->user();
@endphp

<aside class="fixed inset-y-0 left-0 z-40 w-72 transform transition-transform duration-300 lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       style="background:#172554;">
    <div class="flex h-full flex-col">
        {{-- Brand --}}
        <div class="flex items-center gap-3 px-5 h-16 border-b border-white/5">
            <div class="grid place-items-center w-10 h-10 rounded-xl bg-white/10 ring-1 ring-white/15 text-brand-200">
                <x-icon name="mortar" class="w-6 h-6" />
            </div>
            <div class="leading-tight">
                <div class="font-display text-lg text-cream-50">{{ setting(is_bangla() ? 'pharmacy_name_bn' : 'pharmacy_name', 'PharmaCare') }}</div>
                <div class="text-[11px] text-brand-200/60 tracking-wide">{{ __('messages.brand.tagline') }}</div>
            </div>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            @foreach ($nav as $sectionKey => $items)
                @php
                    $visible = collect($items)->filter(fn ($it) =>
                        \Illuminate\Support\Facades\Route::has($it[1])
                        && (empty($it[4]) || $user->hasAnyRole($it[4]))
                    );
                @endphp
                @if ($visible->isNotEmpty())
                    <div>
                        <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.14em] text-brand-200/40">{{ __('messages.'.$sectionKey) }}</p>
                        <div class="space-y-1">
                            @foreach ($visible as [$labelKey, $routeName, $icon, $pattern, $roles])
                                <a href="{{ route($routeName) }}"
                                   class="nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                                    <x-icon name="{{ $icon }}" class="w-[18px] h-[18px] shrink-0" />
                                    <span>{{ __('messages.'.$labelKey) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        {{-- User card --}}
        <div class="p-3 border-t border-white/5">
            <div class="flex items-center gap-3 px-2 py-2 rounded-xl bg-white/5">
                <div class="grid place-items-center w-9 h-9 rounded-full bg-brand-500 text-white text-sm font-bold">
                    {{ $user->initials() }}
                </div>
                <a href="{{ route('profile.edit') }}" class="min-w-0 flex-1 group">
                    <div class="text-sm font-semibold text-cream-50 truncate group-hover:text-amber-soft transition">{{ $user->name }}</div>
                    <div class="text-[11px] text-brand-200/60">{{ $user->roleLabel() }}</div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="{{ __('messages.nav.logout') }}"
                            class="grid place-items-center w-8 h-8 rounded-lg text-brand-200/60 hover:text-white hover:bg-white/10 transition">
                        <x-icon name="logout" class="w-[18px] h-[18px]" />
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>
