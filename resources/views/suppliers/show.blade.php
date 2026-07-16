@extends('layouts.app')
@section('title', $supplier->name)
@section('heading', __('messages.suppliers.title'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <a href="{{ route('suppliers.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <div class="card p-6">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="grid place-items-center w-14 h-14 rounded-2xl bg-cream-100 text-brand-600 shrink-0"><x-icon name="building" class="w-7 h-7" /></div>
                <div>
                    <h2 class="font-display text-2xl text-brand-900">{{ $supplier->name }}</h2>
                    <p class="text-brand-600">{{ $supplier->company ?? '—' }}</p>
                    <div class="flex items-center gap-4 mt-3 text-sm text-brand-600 flex-wrap">
                        @if ($supplier->phone)<span class="flex items-center gap-1.5"><x-icon name="phone" class="w-4 h-4 text-brand-400" /><span class="font-numeric">{{ $supplier->phone }}</span></span>@endif
                        @if ($supplier->email)<span class="flex items-center gap-1.5"><x-icon name="user" class="w-4 h-4 text-brand-400" />{{ $supplier->email }}</span>@endif
                        @if ($supplier->address)<span class="flex items-center gap-1.5"><x-icon name="map-pin" class="w-4 h-4 text-brand-400" />{{ $supplier->address }}</span>@endif
                    </div>
                </div>
            </div>
            <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-ghost btn-sm"><x-icon name="edit" class="w-4 h-4" /> {{ __('messages.common.edit') }}</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-px bg-cream-200 rounded-xl overflow-hidden mt-6">
            <div class="bg-white p-4"><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.suppliers.total_purchases') }}</p><p class="font-semibold text-brand-800 mt-1 font-numeric">{{ $supplier->purchases_count }}</p></div>
            <div class="bg-white p-4"><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.suppliers.opening_balance') }}</p><p class="font-semibold text-brand-800 mt-1 font-numeric">{{ money($supplier->opening_balance) }}</p></div>
            <div class="bg-white p-4"><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.suppliers.due') }}</p><p class="font-semibold mt-1 font-numeric {{ $supplier->due_balance > 0 ? 'text-clay-600' : 'text-brand-800' }}">{{ money($supplier->due_balance) }}</p></div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <h3 class="font-display text-lg text-brand-900 p-5 pb-3">{{ __('messages.purchases.title') }}</h3>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr>
                    <th>{{ __('messages.purchases.invoice_no') }}</th>
                    <th>{{ __('messages.purchases.purchase_date') }}</th>
                    <th class="text-right">{{ __('messages.common.total') }}</th>
                    <th class="text-right">{{ __('messages.common.due') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($purchases as $p)
                        <tr>
                            <td><a href="{{ route('purchases.show', $p) }}" class="font-numeric text-brand-700 hover:underline">{{ $p->invoice_no }}</a></td>
                            <td class="font-numeric">{{ $p->purchase_date->format('d M Y') }}</td>
                            <td class="text-right font-numeric font-semibold">{{ money($p->total) }}</td>
                            <td class="text-right font-numeric {{ $p->due > 0 ? 'text-clay-600' : '' }}">{{ money($p->due) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state icon="truck" :title="__('messages.common.no_data')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
