@extends('layouts.app')
@section('title', $sale->invoice_no)
@section('heading', __('messages.sales.invoice'))

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
            <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('sales.invoice.pdf', ['sale' => $sale, 'download' => 1]) }}" class="btn btn-amber btn-sm"><x-icon name="download" class="w-4 h-4" /> PDF</a>
            <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="print" class="w-4 h-4" /> {{ __('messages.common.print') }}</a>
            @role('admin')
                <form method="POST" action="{{ route('sales.destroy', $sale) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm"><x-icon name="trash" class="w-4 h-4" /></button>
                </form>
            @endrole
        </div>
    </div>

    <div class="card p-6 sm:p-8">
        {{-- Letterhead --}}
        <div class="flex items-start justify-between gap-4 pb-6 border-b border-cream-200">
            <div class="flex items-center gap-3">
                <div class="grid place-items-center w-12 h-12 rounded-xl bg-brand-500 text-white"><x-icon name="mortar" class="w-6 h-6" /></div>
                <div>
                    <h2 class="font-display text-xl text-brand-900">{{ setting('pharmacy_name', 'PharmaCare') }}</h2>
                    <p class="text-xs text-brand-500/70">{{ setting('pharmacy_address') }}</p>
                    <p class="text-xs text-brand-500/70 font-numeric">{{ setting('pharmacy_phone') }}</p>
                </div>
            </div>
            <div class="text-right">
                <span class="badge badge-green">{{ __('messages.sales.invoice') }}</span>
                <p class="font-numeric font-semibold text-brand-800 mt-1">{{ $sale->invoice_no }}</p>
                <p class="text-xs text-brand-500/70 font-numeric">{{ $sale->sale_date->format('d M Y, g:i A') }}</p>
            </div>
        </div>

        {{-- Meta --}}
        <div class="grid sm:grid-cols-3 gap-4 py-5 text-sm">
            <div><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.sales.customer') }}</p><p class="text-brand-800 mt-0.5">{{ $sale->customer->name ?? __('messages.pos.walk_in') }}</p></div>
            <div><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.pos.served_by') }}</p><p class="text-brand-800 mt-0.5">{{ $sale->user->name ?? '—' }}</p></div>
            <div><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.sales.payment_method') }}</p><p class="text-brand-800 mt-0.5">{{ __('messages.pos.'.$sale->payment_method) }}</p></div>
        </div>

        {{-- Items --}}
        <table class="tbl">
            <thead><tr>
                <th>{{ __('messages.nav.medicines') }}</th>
                <th class="text-center">{{ __('messages.common.qty') }}</th>
                <th class="text-right">{{ __('messages.common.price') }}</th>
                <th class="text-right">{{ __('messages.common.total') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td class="font-medium text-brand-800">{{ $item->medicine_name }}</td>
                        <td class="text-center font-numeric">{{ $item->quantity }}</td>
                        <td class="text-right font-numeric">{{ money($item->price) }}</td>
                        <td class="text-right font-numeric font-semibold">{{ money($item->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Totals --}}
        <div class="flex justify-end mt-5">
            <div class="w-full sm:w-72 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.subtotal') }}</span><span class="font-numeric">{{ money($sale->subtotal) }}</span></div>
                @if ($sale->discount > 0)<div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.discount') }}</span><span class="font-numeric text-clay-600">−{{ money($sale->discount) }}</span></div>@endif
                @if ($sale->tax > 0)<div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.vat') }}</span><span class="font-numeric">{{ money($sale->tax) }}</span></div>@endif
                <div class="flex justify-between pt-2 border-t border-cream-200 text-base"><span class="font-semibold text-brand-800">{{ __('messages.common.grand_total') }}</span><span class="font-display text-xl text-brand-900 font-numeric">{{ money($sale->total) }}</span></div>
                <div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.paid') }}</span><span class="font-numeric">{{ money($sale->paid) }}</span></div>
                @if ($sale->due > 0)<div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.due') }}</span><span class="font-numeric text-clay-600 font-semibold">{{ money($sale->due) }}</span></div>@endif
            </div>
        </div>

        <p class="text-center text-sm text-brand-500/70 mt-8 pt-5 border-t border-cream-200">{{ setting(is_bangla() ? 'invoice_footer_bn' : 'invoice_footer') }}</p>
    </div>
</div>
@endsection
