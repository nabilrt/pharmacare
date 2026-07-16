@extends('layouts.app')
@section('title', __('messages.suppliers.title'))
@section('heading', __('messages.suppliers.title'))

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <x-page-header :title="__('messages.suppliers.title')" :subtitle="__('messages.suppliers.subtitle')">
        <x-slot:actions>
            <a href="{{ route('suppliers.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.suppliers.add') }}</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card p-3">
        <div class="relative">
            <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400" />
            <input name="q" value="{{ $filters['q'] ?? '' }}" class="field pl-9" placeholder="{{ __('messages.common.search') }}…">
        </div>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($suppliers as $supplier)
            <div class="card card-lift p-5">
                <div class="flex items-start justify-between gap-3">
                    <a href="{{ route('suppliers.show', $supplier) }}" class="flex items-start gap-3 min-w-0">
                        <div class="grid place-items-center w-11 h-11 rounded-xl bg-cream-100 text-brand-600 shrink-0"><x-icon name="building" class="w-5 h-5" /></div>
                        <div class="min-w-0">
                            <div class="font-semibold text-brand-800 truncate hover:text-brand-600">{{ $supplier->name }}</div>
                            <div class="text-xs text-brand-500/70 truncate">{{ $supplier->company ?? '—' }}</div>
                        </div>
                    </a>
                    <a href="{{ route('suppliers.edit', $supplier) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100 shrink-0"><x-icon name="edit" class="w-4 h-4" /></a>
                </div>
                <div class="mt-4 space-y-1.5 text-sm">
                    @if ($supplier->phone)<div class="flex items-center gap-2 text-brand-600"><x-icon name="phone" class="w-3.5 h-3.5 text-brand-400" /><span class="font-numeric">{{ $supplier->phone }}</span></div>@endif
                    @if ($supplier->address)<div class="flex items-center gap-2 text-brand-600"><x-icon name="map-pin" class="w-3.5 h-3.5 text-brand-400" /><span class="truncate">{{ $supplier->address }}</span></div>@endif
                </div>
                <div class="mt-4 pt-4 border-t border-cream-200 flex items-center justify-between text-sm">
                    <div>
                        <div class="text-[11px] uppercase tracking-wide text-brand-500/60">{{ __('messages.suppliers.total_purchases') }}</div>
                        <div class="font-semibold text-brand-800 font-numeric">{{ money($supplier->purchases_total ?? 0) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] uppercase tracking-wide text-brand-500/60">{{ __('messages.suppliers.due') }}</div>
                        <div class="font-semibold font-numeric {{ $supplier->due_balance > 0 ? 'text-clay-600' : 'text-brand-800' }}">{{ money($supplier->due_balance) }}</div>
                    </div>
                </div>
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3">
                <div class="card"><x-empty-state icon="building" :title="__('messages.common.no_results')" :message="__('messages.suppliers.subtitle')" /></div>
            </div>
        @endforelse
    </div>

    <x-pagination :paginator="$suppliers" />
</div>
@endsection
