@extends('layouts.app')
@section('title', __('messages.reports.stock_report'))
@section('heading', __('messages.reports.stock_report'))

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <x-page-header :title="__('messages.reports.stock_report')" :subtitle="__('messages.inventory.subtitle')">
        <x-slot:actions>
            <a href="{{ route('reports.index') }}" class="btn btn-ghost btn-sm"><x-icon name="chart" class="w-4 h-4" /> {{ __('messages.reports.sales_report') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card :label="__('messages.inventory.valuation')" :value="money_short($stockValue)" icon="coins" tone="brand" :sub="__('messages.inventory.purchase_price')" />
        <x-stat-card :label="__('messages.reports.total_revenue')" :value="money_short($retailValue)" icon="tag" tone="amber" :sub="__('messages.inventory.sale_price')" />
        <x-stat-card :label="__('messages.inventory.total_units')" :value="number_format($totalUnits)" icon="layers" tone="slate" />
        <x-stat-card :label="__('messages.dashboard.expired')" :value="number_format($expired->count())" icon="clock" tone="clay" />
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Value by manufacturer --}}
        <div class="card p-5">
            <h3 class="font-display text-lg text-brand-900 mb-4">{{ __('messages.inventory.valuation') }} — {{ __('messages.medicines.manufacturer') }}</h3>
            <div class="h-64"><canvas id="byMfr"></canvas></div>
        </div>

        {{-- Low stock --}}
        <div class="card p-5">
            <h3 class="font-display text-lg text-brand-900 mb-3">{{ __('messages.reports.low_stock_report') }}</h3>
            <div class="space-y-2 max-h-64 overflow-y-auto -mr-2 pr-2">
                @forelse ($lowStock as $b)
                    <div class="flex items-center justify-between gap-3 py-1.5 border-b border-cream-100 last:border-0">
                        <span class="text-sm text-brand-800 truncate">{{ $b->medicine->brand_name ?? '—' }}</span>
                        <span class="badge badge-amber font-numeric shrink-0">{{ $b->quantity }}</span>
                    </div>
                @empty
                    <x-empty-state icon="check-circle" :title="__('messages.dashboard.no_alerts')" />
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Expiring --}}
        <div class="card overflow-hidden">
            <h3 class="font-display text-lg text-brand-900 p-5 pb-3">{{ __('messages.reports.expiry_report') }} — {{ __('messages.inventory.near_expiry') }}</h3>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>{{ __('messages.medicines.brand_name') }}</th><th>{{ __('messages.inventory.expiry') }}</th><th class="text-center">{{ __('messages.inventory.in_stock') }}</th></tr></thead>
                    <tbody>
                        @forelse ($expiring as $b)
                            <tr>
                                <td class="text-brand-800">{{ $b->medicine->brand_name ?? '—' }}</td>
                                <td class="font-numeric text-sm text-amber-accent">{{ $b->expiry_date->format('d M Y') }}</td>
                                <td class="text-center font-numeric">{{ $b->quantity }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><x-empty-state icon="check-circle" :title="__('messages.dashboard.no_alerts')" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Expired --}}
        <div class="card overflow-hidden">
            <h3 class="font-display text-lg text-brand-900 p-5 pb-3">{{ __('messages.inventory.expired') }}</h3>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>{{ __('messages.medicines.brand_name') }}</th><th>{{ __('messages.inventory.expiry') }}</th><th class="text-center">{{ __('messages.inventory.in_stock') }}</th></tr></thead>
                    <tbody>
                        @forelse ($expired as $b)
                            <tr>
                                <td class="text-brand-800">{{ $b->medicine->brand_name ?? '—' }}</td>
                                <td class="font-numeric text-sm text-clay-600">{{ $b->expiry_date->format('d M Y') }}</td>
                                <td class="text-center font-numeric">{{ $b->quantity }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><x-empty-state icon="check-circle" :title="__('messages.dashboard.no_alerts')" /></td></tr>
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
    const c = document.getElementById('byMfr');
    if (c) {
        new Chart(c, {
            type: 'bar',
            data: {
                labels: @json($byManufacturer->pluck('name')),
                datasets: [{ label: '{{ __('messages.inventory.valuation') }}', data: @json($byManufacturer->pluck('value')), backgroundColor: '#1e3a8a', borderRadius: 5, maxBarThickness: 22 }],
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => '{{ currency_symbol() }} ' + window.bnDigits(c.parsed.x.toLocaleString()) } } },
                scales: { x: { beginAtZero: true, border: { display: false }, grid: { color: '#e2e8f0' }, ticks: { callback: v => window.bnDigits(v>=1000?(v/1000)+'k':v) } }, y: { grid: { display: false }, border: { display: false } } } },
        });
    }
});
</script>
@endpush
