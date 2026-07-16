@extends('layouts.app')
@section('title', $purchase->invoice_no)
@section('heading', __('messages.purchases.title'))

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <a href="{{ route('purchases.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
            <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
        </a>
        <form method="POST" action="{{ route('purchases.destroy', $purchase) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-sm"><x-icon name="trash" class="w-4 h-4" /> {{ __('messages.common.delete') }}</button>
        </form>
    </div>

    <div class="card p-6">
        <div class="flex items-start justify-between gap-4 pb-5 border-b border-cream-200">
            <div>
                <p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.purchases.invoice_no') }}</p>
                <h2 class="font-display text-2xl text-brand-900 font-numeric">{{ $purchase->invoice_no }}</h2>
            </div>
            <div class="text-right">
                <p class="text-sm text-brand-600">{{ $purchase->supplier->name ?? '—' }}</p>
                <p class="text-sm text-brand-500/70 font-numeric">{{ $purchase->purchase_date->format('d M Y') }}</p>
                <span class="badge {{ $purchase->status === 'received' ? 'badge-green' : 'badge-amber' }} mt-1">{{ __('messages.purchases.'.$purchase->status) }}</span>
            </div>
        </div>

        <table class="tbl mt-4">
            <thead><tr>
                <th>{{ __('messages.nav.medicines') }}</th>
                <th class="text-center">{{ __('messages.common.qty') }}</th>
                <th class="text-right">{{ __('messages.inventory.purchase_price') }}</th>
                <th class="text-right">{{ __('messages.common.total') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($purchase->items as $item)
                    <tr>
                        <td>
                            <div class="font-medium text-brand-800">{{ $item->medicine->brand_name ?? '—' }}</div>
                            <div class="text-xs text-brand-500/70">
                                @if ($item->batch_no) {{ __('messages.inventory.batch_no') }}: {{ $item->batch_no }} @endif
                                @if ($item->expiry_date) · {{ $item->expiry_date->format('M Y') }} @endif
                            </div>
                        </td>
                        <td class="text-center font-numeric">{{ $item->quantity }}</td>
                        <td class="text-right font-numeric">{{ money($item->purchase_price) }}</td>
                        <td class="text-right font-numeric font-semibold">{{ money($item->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="flex justify-end mt-5">
            <div class="w-full sm:w-64 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.subtotal') }}</span><span class="font-numeric">{{ money($purchase->subtotal) }}</span></div>
                <div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.discount') }}</span><span class="font-numeric">−{{ money($purchase->discount) }}</span></div>
                <div class="flex justify-between pt-2 border-t border-cream-200 text-base"><span class="font-semibold text-brand-800">{{ __('messages.common.grand_total') }}</span><span class="font-display text-lg text-brand-900 font-numeric">{{ money($purchase->total) }}</span></div>
                <div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.paid') }}</span><span class="font-numeric">{{ money($purchase->paid) }}</span></div>
                <div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.due') }}</span><span class="font-numeric {{ $purchase->due > 0 ? 'text-clay-600 font-semibold' : '' }}">{{ money($purchase->due) }}</span></div>
            </div>
        </div>

        @if ($purchase->note)
            <p class="text-sm text-brand-500/80 mt-4 pt-4 border-t border-cream-200"><span class="font-semibold text-brand-700">{{ __('messages.common.note') }}:</span> {{ $purchase->note }}</p>
        @endif
    </div>
</div>
@endsection
