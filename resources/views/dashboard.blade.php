@extends('layouts.app')
@section('title', __('messages.dashboard.title'))
@section('heading', __('messages.dashboard.title'))

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    {{-- Greeting --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 animate-rise">
        <div>
            <p class="font-display text-2xl text-brand-900">{{ __(greeting_key()) }}, {{ auth()->user()->name }} 👋</p>
            <p class="text-brand-600/70 text-sm mt-0.5">{{ __('messages.dashboard.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-2">
            @role('admin,cashier')
                @if (Route::has('pos'))
                    <a href="{{ route('pos') }}" class="btn btn-primary btn-sm"><x-icon name="scan" class="w-4 h-4" /> {{ __('messages.dashboard.new_sale') }}</a>
                @endif
            @endrole
            @role('admin,pharmacist')
                @if (Route::has('purchases.create'))
                    <a href="{{ route('purchases.create') }}" class="btn btn-ghost btn-sm"><x-icon name="truck" class="w-4 h-4" /> {{ __('messages.dashboard.add_purchase') }}</a>
                @endif
            @endrole
        </div>
    </div>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card :label="__('messages.dashboard.revenue_today')" :value="money_short($revenueToday)" icon="coins" tone="brand"
                     :sub="$salesToday.' '.__('messages.dashboard.transactions')" />
        <x-stat-card :label="__('messages.dashboard.revenue_month')" :value="money_short($revenueMonth)" icon="wallet" tone="amber" />
        <x-stat-card :label="__('messages.dashboard.profit_month')" :value="money_short($profitMonth)" icon="trending-up" tone="brand" />
        <x-stat-card :label="__('messages.dashboard.stock_value')" :value="money_short($stockValue)" icon="layers" tone="slate"
                     :sub="number_format($totalMedicines).' '.__('messages.nav.medicines')" />
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Sales trend --}}
        <div class="lg:col-span-2 card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-lg text-brand-900">{{ __('messages.dashboard.sales_trend') }}</h3>
                <span class="badge badge-green"><x-icon name="dot" class="w-3 h-3" /> {{ money(collect($trendValues)->sum()) }}</span>
            </div>
            <div class="h-64"><canvas id="salesTrend"></canvas></div>
        </div>

        {{-- Alerts --}}
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-lg text-brand-900">{{ __('messages.dashboard.stock_alerts') }}</h3>
                @if (Route::has('inventory.index'))
                    <a href="{{ route('inventory.index', ['status' => 'low']) }}" class="text-sm text-brand-600 hover:underline">{{ __('messages.common.view_all') }}</a>
                @endif
            </div>

            <div class="grid grid-cols-3 gap-2 mb-4">
                <div class="rounded-lg bg-amber-soft/50 p-2.5 text-center">
                    <div class="font-display text-xl text-[#8a5e12] font-numeric">{{ $lowStock }}</div>
                    <div class="text-[10px] uppercase tracking-wide text-[#8a5e12]/70">{{ __('messages.inventory.low') }}</div>
                </div>
                <div class="rounded-lg bg-clay-500/10 p-2.5 text-center">
                    <div class="font-display text-xl text-clay-600 font-numeric">{{ $expiringSoon }}</div>
                    <div class="text-[10px] uppercase tracking-wide text-clay-600/70">{{ __('messages.inventory.near_expiry') }}</div>
                </div>
                <div class="rounded-lg bg-brand-100 p-2.5 text-center">
                    <div class="font-display text-xl text-brand-700 font-numeric">{{ $expired }}</div>
                    <div class="text-[10px] uppercase tracking-wide text-brand-700/70">{{ __('messages.inventory.expired') }}</div>
                </div>
            </div>

            <div class="space-y-2 max-h-56 overflow-y-auto -mr-2 pr-2">
                @forelse ($alertBatches as $batch)
                    <div class="flex items-center gap-3 py-1.5">
                        <div class="w-1.5 h-8 rounded-full {{ $batch->isExpired() ? 'bg-brand-400' : ($batch->quantity <= (int) setting('low_stock_threshold',10) ? 'bg-amber-accent' : 'bg-clay-400') }}"></div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-brand-800 truncate">{{ $batch->medicine->brand_name ?? '—' }}</p>
                            <p class="text-xs text-brand-500/70">
                                {{ __('messages.inventory.in_stock') }}: <span class="font-numeric">{{ $batch->quantity }}</span>
                                @if ($batch->expiry_date) · {{ __('messages.inventory.expiry') }}: <span class="font-numeric">{{ $batch->expiry_date->format('M Y') }}</span> @endif
                            </p>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="check-circle" :title="__('messages.dashboard.no_alerts')" />
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-5 gap-6">
        {{-- Top medicines --}}
        <div class="lg:col-span-2 card p-5">
            <h3 class="font-display text-lg text-brand-900 mb-4">{{ __('messages.dashboard.top_medicines') }}</h3>
            <div class="space-y-3">
                @forelse ($topMedicines as $i => $m)
                    <div class="flex items-center gap-3">
                        <span class="grid place-items-center w-7 h-7 rounded-lg bg-cream-100 text-brand-600 text-xs font-bold font-numeric shrink-0">{{ $i + 1 }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-brand-800 truncate">{{ $m->medicine_name }}</p>
                            <div class="mt-1 h-1.5 rounded-full bg-cream-200 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-brand-400 to-brand-600" style="width: {{ $topMedicines->max('qty') ? ($m->qty / $topMedicines->max('qty') * 100) : 0 }}%"></div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-semibold text-brand-800 font-numeric">{{ $m->qty }}</p>
                            <p class="text-[11px] text-brand-500/60">{{ __('messages.dashboard.units_sold') }}</p>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="chart-bar" :title="__('messages.common.no_data')" />
                @endforelse
            </div>
        </div>

        {{-- Recent sales --}}
        <div class="lg:col-span-3 card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-lg text-brand-900">{{ __('messages.dashboard.recent_sales') }}</h3>
                @if (Route::has('sales.index'))
                    <a href="{{ route('sales.index') }}" class="text-sm text-brand-600 hover:underline">{{ __('messages.common.view_all') }}</a>
                @endif
            </div>
            <div class="overflow-x-auto -mx-5">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>{{ __('messages.sales.invoice_no') }}</th>
                            <th>{{ __('messages.sales.customer') }}</th>
                            <th class="text-right">{{ __('messages.common.total') }}</th>
                            <th class="text-right">{{ __('messages.common.date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentSales as $sale)
                            <tr>
                                <td>
                                    @if (Route::has('sales.show'))
                                        <a href="{{ route('sales.show', $sale) }}" class="font-medium text-brand-700 hover:underline font-numeric">{{ $sale->invoice_no }}</a>
                                    @else
                                        <span class="font-numeric">{{ $sale->invoice_no }}</span>
                                    @endif
                                </td>
                                <td class="text-brand-700">{{ $sale->customer->name ?? __('messages.pos.walk_in') }}</td>
                                <td class="text-right font-semibold font-numeric">{{ money($sale->total) }}</td>
                                <td class="text-right text-brand-500/70 text-xs font-numeric">{{ $sale->sale_date->format('M j, g:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state icon="receipt" :title="__('messages.common.no_data')" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('salesTrend');
        if (!ctx) return;
        const grad = ctx.getContext('2d').createLinearGradient(0, 0, 0, 260);
        grad.addColorStop(0, 'rgba(30,58,138,0.22)');
        grad.addColorStop(1, 'rgba(30,58,138,0)');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($trendLabels).map(s => window.bnText(s)),
                datasets: [{
                    label: '{{ __('messages.reports.total_revenue') }}',
                    data: @json($trendValues),
                    borderColor: '#1e3a8a',
                    backgroundColor: grad,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: '#172554',
                }],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => '{{ currency_symbol() }} ' + window.bnDigits(c.parsed.y.toLocaleString()) } } },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#e2e8f0' }, ticks: { callback: v => window.bnDigits(v >= 1000 ? (v/1000)+'k' : v) } },
                },
            },
        });
    });
</script>
@endpush
