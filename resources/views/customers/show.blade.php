@extends('layouts.app')
@section('title', $customer->name)
@section('heading', __('messages.customers.title'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <div class="card p-6">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="grid place-items-center w-14 h-14 rounded-full bg-cream-100 text-brand-600 text-xl font-bold">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</div>
                <div>
                    <h2 class="font-display text-2xl text-brand-900">{{ $customer->name }}</h2>
                    <div class="flex items-center gap-4 mt-2 text-sm text-brand-600 flex-wrap">
                        @if ($customer->phone)<span class="flex items-center gap-1.5"><x-icon name="phone" class="w-4 h-4 text-brand-400" /><span class="font-numeric">{{ $customer->phone }}</span></span>@endif
                        @if ($customer->address)<span class="flex items-center gap-1.5"><x-icon name="map-pin" class="w-4 h-4 text-brand-400" />{{ $customer->address }}</span>@endif
                    </div>
                </div>
            </div>
            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-ghost btn-sm"><x-icon name="edit" class="w-4 h-4" /> {{ __('messages.common.edit') }}</a>
        </div>

        <div class="grid grid-cols-3 gap-px bg-cream-200 rounded-xl overflow-hidden mt-6">
            <div class="bg-white p-4"><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.customers.purchases_count') }}</p><p class="font-semibold text-brand-800 mt-1 font-numeric">{{ $customer->sales_count }}</p></div>
            <div class="bg-white p-4"><p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.customers.total_spent') }}</p><p class="font-semibold text-brand-800 mt-1 font-numeric">{{ money($totalSpent) }}</p></div>
            <div class="bg-white p-4">
                <p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.customers.due') }}</p>
                <div class="flex items-center gap-2 mt-1">
                    <p class="font-semibold font-numeric {{ $customer->due_balance > 0 ? 'text-clay-600' : 'text-brand-800' }}">{{ money($customer->due_balance) }}</p>
                    @if ($customer->due_balance > 0)
                        <form method="POST" action="{{ route('customers.clear-due', $customer) }}">@csrf<button class="badge badge-green">{{ __('messages.customers.clear_due') }}</button></form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <h3 class="font-display text-lg text-brand-900 p-5 pb-3">{{ __('messages.sales.title') }}</h3>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr>
                    <th>{{ __('messages.sales.invoice_no') }}</th>
                    <th>{{ __('messages.common.date') }}</th>
                    <th class="text-center">{{ __('messages.sales.payment_method') }}</th>
                    <th class="text-right">{{ __('messages.common.total') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($sales as $s)
                        <tr>
                            <td><a href="{{ route('sales.show', $s) }}" class="font-numeric text-brand-700 hover:underline">{{ $s->invoice_no }}</a></td>
                            <td class="font-numeric text-sm">{{ $s->sale_date->format('d M Y') }}</td>
                            <td class="text-center"><span class="badge badge-gray">{{ __('messages.pos.'.$s->payment_method) }}</span></td>
                            <td class="text-right font-numeric font-semibold">{{ money($s->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state icon="receipt" :title="__('messages.common.no_data')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
