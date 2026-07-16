@extends('layouts.app')
@section('title', __('messages.purchases.title'))
@section('heading', __('messages.purchases.title'))

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <x-page-header :title="__('messages.purchases.title')" :subtitle="__('messages.purchases.subtitle')">
        <x-slot:actions>
            <a href="{{ route('purchases.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.purchases.add') }}</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card p-3">
        <div class="relative">
            <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400" />
            <input name="q" value="{{ $filters['q'] ?? '' }}" class="field pl-9 font-numeric" placeholder="{{ __('messages.purchases.invoice_no') }}…">
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr>
                    <th>{{ __('messages.purchases.invoice_no') }}</th>
                    <th>{{ __('messages.purchases.supplier') }}</th>
                    <th class="hidden sm:table-cell">{{ __('messages.purchases.purchase_date') }}</th>
                    <th class="text-right">{{ __('messages.common.total') }}</th>
                    <th class="text-right hidden md:table-cell">{{ __('messages.common.due') }}</th>
                    <th class="text-right">{{ __('messages.common.actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($purchases as $p)
                        <tr>
                            <td><a href="{{ route('purchases.show', $p) }}" class="font-numeric font-semibold text-brand-700 hover:underline">{{ $p->invoice_no }}</a></td>
                            <td class="text-brand-700">{{ $p->supplier->name ?? '—' }}</td>
                            <td class="hidden sm:table-cell font-numeric text-sm">{{ $p->purchase_date->format('d M Y') }}</td>
                            <td class="text-right font-numeric font-semibold">{{ money($p->total) }}</td>
                            <td class="text-right hidden md:table-cell font-numeric {{ $p->due > 0 ? 'text-clay-600' : '' }}">{{ money($p->due) }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('purchases.show', $p) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100"><x-icon name="eye" class="w-4 h-4" /></a>
                                    <form method="POST" action="{{ route('purchases.destroy', $p) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
                                        @csrf @method('DELETE')
                                        <button class="grid place-items-center w-8 h-8 rounded-lg text-clay-500 hover:bg-clay-500/10"><x-icon name="trash" class="w-4 h-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="truck" :title="__('messages.common.no_data')" :message="__('messages.purchases.subtitle')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$purchases" />
</div>
@endsection
