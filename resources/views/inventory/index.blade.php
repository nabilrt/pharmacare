@extends('layouts.app')
@section('title', __('messages.inventory.title'))
@section('heading', __('messages.inventory.title'))

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <x-page-header :title="__('messages.inventory.title')" :subtitle="__('messages.inventory.subtitle')">
        <x-slot:actions>
            <a href="{{ route('inventory.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.inventory.add_stock') }}</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Summary tiles --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card :label="__('messages.inventory.total_units')" :value="number_format($totalUnits)" icon="layers" tone="brand" />
        <x-stat-card :label="__('messages.inventory.valuation')" :value="money_short($stockValue)" icon="coins" tone="amber" />
        <x-stat-card :label="__('messages.inventory.low')" :value="number_format($lowCount)" icon="alert" tone="amber" />
        <x-stat-card :label="__('messages.inventory.expired')" :value="number_format($expiredCount)" icon="clock" tone="clay" />
    </div>

    {{-- Filter chips + search --}}
    <form method="GET" class="card p-4">
        <div class="flex flex-col md:flex-row md:items-center gap-3">
            <div class="relative flex-1">
                <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400" />
                <input name="q" value="{{ $filters['q'] ?? '' }}" class="field pl-9" placeholder="{{ __('messages.medicines.brand_name') }}…">
            </div>
            <div class="flex items-center gap-1.5 flex-wrap">
                @php
                    $statuses = [
                        '' => 'inventory.all_batches',
                        'low' => 'inventory.low',
                        'near' => 'inventory.near_expiry',
                        'expired' => 'inventory.expired',
                        'out' => 'inventory.out',
                    ];
                    $active = $filters['status'] ?? '';
                @endphp
                @foreach ($statuses as $val => $labelKey)
                    <a href="{{ route('inventory.index', array_filter(['status' => $val, 'q' => $filters['q'] ?? null])) }}"
                       class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ $active === $val ? 'bg-brand-500 text-white shadow-sm' : 'bg-cream-100 text-brand-700 hover:bg-cream-200' }}">
                        {{ __('messages.'.$labelKey) }}
                    </a>
                @endforeach
            </div>
        </div>
    </form>

    {{-- Batches table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>{{ __('messages.medicines.brand_name') }}</th>
                        <th class="hidden sm:table-cell">{{ __('messages.inventory.batch_no') }}</th>
                        <th>{{ __('messages.inventory.expiry_date') }}</th>
                        <th class="text-right hidden md:table-cell">{{ __('messages.inventory.sale_price') }}</th>
                        <th class="text-center">{{ __('messages.inventory.in_stock') }}</th>
                        <th class="text-center">{{ __('messages.common.status') }}</th>
                        <th class="text-right">{{ __('messages.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td>
                                <a href="{{ route('medicines.show', $batch->medicine_id) }}" class="font-semibold text-brand-800 hover:text-brand-600">{{ $batch->medicine->brand_name ?? '—' }}</a>
                                <div class="text-xs text-brand-500/70">{{ $batch->medicine->dosage_form ?? '' }}</div>
                            </td>
                            <td class="hidden sm:table-cell font-numeric text-sm">{{ $batch->batch_no ?? '—' }}</td>
                            <td class="font-numeric text-sm {{ $batch->isExpired() ? 'text-clay-600 font-semibold' : '' }}">{{ $batch->expiry_date?->format('d M Y') ?? '—' }}</td>
                            <td class="text-right hidden md:table-cell font-numeric font-semibold">{{ money($batch->sale_price) }}</td>
                            <td class="text-center font-numeric font-semibold {{ $batch->quantity <= $threshold ? 'text-amber-accent' : 'text-brand-800' }}">{{ $batch->quantity }}</td>
                            <td class="text-center">
                                @if ($batch->isExpired())
                                    <span class="badge badge-clay">{{ __('messages.inventory.expired') }}</span>
                                @elseif ($batch->isNearExpiry())
                                    <span class="badge badge-amber">{{ __('messages.inventory.near_expiry') }}</span>
                                @elseif ($batch->quantity <= 0)
                                    <span class="badge badge-gray">{{ __('messages.inventory.out') }}</span>
                                @elseif ($batch->isLowStock())
                                    <span class="badge badge-amber">{{ __('messages.inventory.low') }}</span>
                                @else
                                    <span class="badge badge-green">{{ __('messages.inventory.good') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('inventory.edit', $batch) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100" title="{{ __('messages.common.edit') }}"><x-icon name="edit" class="w-4 h-4" /></a>
                                    <form method="POST" action="{{ route('inventory.destroy', $batch) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
                                        @csrf @method('DELETE')
                                        <button class="grid place-items-center w-8 h-8 rounded-lg text-clay-500 hover:bg-clay-500/10" title="{{ __('messages.common.delete') }}"><x-icon name="trash" class="w-4 h-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state icon="box" :title="__('messages.common.no_results')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$batches" />
</div>
@endsection
