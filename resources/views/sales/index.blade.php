@extends('layouts.app')
@section('title', __('messages.sales.title'))
@section('heading', __('messages.sales.title'))

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <x-page-header :title="__('messages.sales.title')" :subtitle="__('messages.sales.subtitle')">
        <x-slot:actions>
            @role('admin,cashier')
                <a href="{{ route('pos') }}" class="btn btn-primary"><x-icon name="scan" class="w-4 h-4" /> {{ __('messages.pos.title') }}</a>
            @endrole
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card p-4 grid sm:grid-cols-4 gap-3">
        <div class="sm:col-span-2 relative">
            <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400" />
            <input name="q" value="{{ $filters['q'] ?? '' }}" class="field pl-9 font-numeric" placeholder="{{ __('messages.sales.invoice_no') }}…">
        </div>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="field font-numeric">
        <div class="flex gap-2">
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="field font-numeric">
            <button class="btn btn-primary btn-sm shrink-0"><x-icon name="filter" class="w-4 h-4" /></button>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr>
                    <th>{{ __('messages.sales.invoice_no') }}</th>
                    <th class="hidden sm:table-cell">{{ __('messages.sales.customer') }}</th>
                    <th class="hidden md:table-cell">{{ __('messages.sales.cashier') }}</th>
                    <th class="text-center">{{ __('messages.sales.payment_method') }}</th>
                    <th class="text-right">{{ __('messages.common.total') }}</th>
                    <th class="text-right hidden lg:table-cell">{{ __('messages.common.date') }}</th>
                    <th class="text-right">{{ __('messages.common.actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td><a href="{{ route('sales.show', $sale) }}" class="font-numeric font-semibold text-brand-700 hover:underline">{{ $sale->invoice_no }}</a></td>
                            <td class="hidden sm:table-cell text-brand-700">{{ $sale->customer->name ?? __('messages.pos.walk_in') }}</td>
                            <td class="hidden md:table-cell text-brand-600 text-sm">{{ $sale->user->name ?? '—' }}</td>
                            <td class="text-center">
                                @php $pm = ['cash'=>'badge-green','card'=>'badge-gray','mobile'=>'badge-amber','due'=>'badge-clay'][$sale->payment_method] ?? 'badge-gray'; @endphp
                                <span class="badge {{ $pm }}">{{ __('messages.pos.'.$sale->payment_method) }}</span>
                            </td>
                            <td class="text-right font-numeric font-semibold">{{ money($sale->total) }}</td>
                            <td class="text-right hidden lg:table-cell text-brand-500/70 text-xs font-numeric">{{ $sale->sale_date->format('d M, g:i A') }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('sales.show', $sale) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100"><x-icon name="eye" class="w-4 h-4" /></a>
                                    <a href="{{ route('sales.invoice.pdf', ['sale' => $sale, 'download' => 1]) }}" class="grid place-items-center w-8 h-8 rounded-lg text-amber-accent hover:bg-cream-100" title="PDF"><x-icon name="download" class="w-4 h-4" /></a>
                                    <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100"><x-icon name="print" class="w-4 h-4" /></a>
                                    @role('admin')
                                        <form method="POST" action="{{ route('sales.destroy', $sale) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
                                            @csrf @method('DELETE')
                                            <button class="grid place-items-center w-8 h-8 rounded-lg text-clay-500 hover:bg-clay-500/10"><x-icon name="trash" class="w-4 h-4" /></button>
                                        </form>
                                    @endrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state icon="receipt" :title="__('messages.common.no_data')" :message="__('messages.sales.subtitle')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$sales" />
</div>
@endsection
