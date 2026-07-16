@extends('layouts.app')
@section('title', __('messages.customers.title'))
@section('heading', __('messages.customers.title'))

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <x-page-header :title="__('messages.customers.title')" :subtitle="__('messages.customers.subtitle')">
        <x-slot:actions>
            <a href="{{ route('customers.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.customers.add') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid sm:grid-cols-3 gap-4">
        <x-stat-card :label="__('messages.customers.title')" :value="number_format($customers->total())" icon="users" tone="brand" />
        <x-stat-card :label="__('messages.customers.due')" :value="money_short($totalDue)" icon="wallet" tone="clay" />
        <div class="card p-4 flex items-center gap-2">
            <form method="GET" class="flex-1 flex gap-2">
                <div class="relative flex-1">
                    <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400" />
                    <input name="q" value="{{ $filters['q'] ?? '' }}" class="field pl-9" placeholder="{{ __('messages.common.search') }}…">
                </div>
                <a href="{{ route('customers.index', ['filter' => ($filters['filter'] ?? '') === 'due' ? null : 'due']) }}"
                   class="btn btn-sm shrink-0 {{ ($filters['filter'] ?? '') === 'due' ? 'btn-amber' : 'btn-ghost' }}">{{ __('messages.customers.due') }}</a>
            </form>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr>
                    <th>{{ __('messages.common.name') }}</th>
                    <th class="hidden sm:table-cell">{{ __('messages.common.phone') }}</th>
                    <th class="text-center">{{ __('messages.customers.purchases_count') }}</th>
                    <th class="text-right hidden md:table-cell">{{ __('messages.customers.total_spent') }}</th>
                    <th class="text-right">{{ __('messages.customers.due') }}</th>
                    <th class="text-right">{{ __('messages.common.actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('customers.show', $customer) }}" class="flex items-center gap-3">
                                    <span class="grid place-items-center w-9 h-9 rounded-full bg-cream-100 text-brand-600 text-xs font-bold shrink-0">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                                    <span class="font-semibold text-brand-800 hover:text-brand-600">{{ $customer->name }}</span>
                                </a>
                            </td>
                            <td class="hidden sm:table-cell font-numeric text-sm text-brand-600">{{ $customer->phone ?? '—' }}</td>
                            <td class="text-center font-numeric">{{ $customer->sales_count }}</td>
                            <td class="text-right hidden md:table-cell font-numeric">{{ money($customer->sales_total ?? 0) }}</td>
                            <td class="text-right font-numeric font-semibold {{ $customer->due_balance > 0 ? 'text-clay-600' : 'text-brand-800' }}">{{ money($customer->due_balance) }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    @if ($customer->due_balance > 0)
                                        <form method="POST" action="{{ route('customers.clear-due', $customer) }}" onsubmit="return confirm('{{ __('messages.customers.clear_due') }}?')">
                                            @csrf
                                            <button class="badge badge-green hover:opacity-80" title="{{ __('messages.customers.clear_due') }}">{{ __('messages.customers.clear_due') }}</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('customers.edit', $customer) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100"><x-icon name="edit" class="w-4 h-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="users" :title="__('messages.common.no_results')" :message="__('messages.customers.subtitle')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$customers" />
</div>
@endsection
