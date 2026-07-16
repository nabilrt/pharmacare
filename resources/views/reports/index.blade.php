@extends('layouts.app')
@section('title', __('messages.reports.title'))
@section('heading', __('messages.reports.title'))

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <x-page-header :title="__('messages.reports.sales_report')" :subtitle="__('messages.reports.subtitle')">
        <x-slot:actions>
            <a href="{{ route('reports.stock') }}" class="btn btn-ghost btn-sm"><x-icon name="box" class="w-4 h-4" /> {{ __('messages.reports.stock_report') }}</a>
            <a href="{{ route('reports.export.sales', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-amber btn-sm"><x-icon name="download" class="w-4 h-4" /> {{ __('messages.common.export_csv') }}</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Date range --}}
    <form method="GET" class="card p-4 flex flex-col sm:flex-row sm:items-end gap-3">
        <div class="flex items-center gap-1.5 flex-wrap">
            @foreach (['today' => 'common.today', 'week' => 'common.this_week', 'month' => 'common.this_month', 'year' => 'common.this_year'] as $val => $labelKey)
                <a href="{{ route('reports.index', ['preset' => $val]) }}"
                   class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ $preset === $val && !request('from') ? 'bg-brand-500 text-white' : 'bg-cream-100 text-brand-700 hover:bg-cream-200' }}">
                    {{ __('messages.'.$labelKey) }}
                </a>
            @endforeach
        </div>
        <div class="flex-1"></div>
        <div class="flex items-end gap-2">
            <div>
                <label class="label !mb-1">{{ __('messages.common.from') }}</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="field font-numeric">
            </div>
            <div>
                <label class="label !mb-1">{{ __('messages.common.to') }}</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="field font-numeric">
            </div>
            <button class="btn btn-primary btn-sm"><x-icon name="filter" class="w-4 h-4" /></button>
        </div>
    </form>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card :label="__('messages.reports.total_revenue')" :value="money_short($agg->revenue)" icon="coins" tone="brand" :sub="number_format($agg->cnt).' '.__('messages.dashboard.transactions')" />
        <x-stat-card :label="__('messages.reports.gross_profit')" :value="money_short($agg->profit)" icon="trending-up" tone="brand"
                     :sub="($agg->revenue > 0 ? round($agg->profit / $agg->revenue * 100, 1) : 0).'% '.__('messages.reports.margin')" />
        <x-stat-card :label="__('messages.reports.total_cost')" :value="money_short($agg->cost)" icon="wallet" tone="amber" />
        <x-stat-card :label="__('messages.reports.total_discount')" :value="money_short($agg->discount)" icon="tag" tone="slate" />
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Revenue by day --}}
        <div class="lg:col-span-2 card p-5">
            <h3 class="font-display text-lg text-brand-900 mb-4">{{ __('messages.reports.by_day') }}</h3>
            <div class="h-72"><canvas id="revByDay"></canvas></div>
        </div>
        {{-- By payment --}}
        <div class="card p-5">
            <h3 class="font-display text-lg text-brand-900 mb-4">{{ __('messages.reports.by_payment') }}</h3>
            <div class="h-56"><canvas id="byPayment"></canvas></div>
        </div>
    </div>

    {{-- Top products --}}
    <div class="card overflow-hidden">
        <h3 class="font-display text-lg text-brand-900 p-5 pb-3">{{ __('messages.reports.top_products') }}</h3>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr>
                    <th>{{ __('messages.nav.medicines') }}</th>
                    <th class="text-center">{{ __('messages.dashboard.units_sold') }}</th>
                    <th class="text-right">{{ __('messages.reports.total_revenue') }}</th>
                    <th class="text-right">{{ __('messages.sales.profit') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($topProducts as $p)
                        <tr>
                            <td class="font-medium text-brand-800">{{ $p->medicine_name }}</td>
                            <td class="text-center font-numeric">{{ $p->qty }}</td>
                            <td class="text-right font-numeric font-semibold">{{ money($p->revenue) }}</td>
                            <td class="text-right font-numeric text-brand-600">{{ money($p->profit) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state icon="chart-bar" :title="__('messages.common.no_data')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const c1 = document.getElementById('revByDay');
    if (c1) {
        const g = c1.getContext('2d').createLinearGradient(0,0,0,288);
        g.addColorStop(0,'rgba(30,58,138,.28)'); g.addColorStop(1,'rgba(30,58,138,0)');
        new Chart(c1, {
            type: 'bar',
            data: { labels: @json($dayLabels).map(s => window.bnText(s)), datasets: [{ label: '{{ __('messages.reports.total_revenue') }}', data: @json($dayValues), backgroundColor: g, borderColor: '#1e3a8a', borderWidth: 1.5, borderRadius: 5, maxBarThickness: 26 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => '{{ currency_symbol() }} ' + window.bnDigits(c.parsed.y.toLocaleString()) } } },
                scales: { x: { grid: { display: false }, border: { display: false } }, y: { beginAtZero: true, border: { display: false }, grid: { color: '#e2e8f0' }, ticks: { callback: v => window.bnDigits(v>=1000?(v/1000)+'k':v) } } } },
        });
    }
    const c2 = document.getElementById('byPayment');
    if (c2) {
        new Chart(c2, {
            type: 'doughnut',
            data: {
                labels: @json(array_map(fn($k) => __('messages.pos.'.$k), array_keys($byPayment))),
                datasets: [{ data: @json(array_values($byPayment)), backgroundColor: ['#1e3a8a','#2f52b0','#4d72c8','#7d9cdb'], borderWidth: 2, borderColor: '#fff' }],
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.label + ': {{ currency_symbol() }} ' + window.bnDigits(c.parsed.toLocaleString()) } } } },
        });
    }
});
</script>
@endpush
