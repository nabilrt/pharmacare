@extends('layouts.app')
@section('title', __('messages.medicines.title'))
@section('heading', __('messages.medicines.title'))

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <x-page-header :title="__('messages.medicines.title')" :subtitle="__('messages.medicines.subtitle')">
        <x-slot:actions>
            @role('admin,pharmacist')
                <a href="{{ route('medicines.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.medicines.add') }}</a>
            @endrole
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <form method="GET" class="card p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-4">
                <div class="relative">
                    <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400" />
                    <input name="q" value="{{ $filters['q'] ?? '' }}" class="field pl-9" placeholder="{{ __('messages.pos.scan_or_search') }}">
                </div>
            </div>
            <div class="md:col-span-2">
                <select name="type" class="field">
                    <option value="">{{ __('messages.medicines.all_types') }}</option>
                    <option value="allopathic" @selected(($filters['type'] ?? '')==='allopathic')>{{ __('messages.medicines.allopathic') }}</option>
                    <option value="herbal" @selected(($filters['type'] ?? '')==='herbal')>{{ __('messages.medicines.herbal') }}</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <select name="dosage_form" class="field">
                    <option value="">{{ __('messages.medicines.all_forms') }}</option>
                    @foreach ($dosageForms as $df)
                        <option value="{{ $df }}" @selected(($filters['dosage_form'] ?? '')===$df)>{{ $df }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <select name="manufacturer" class="field">
                    <option value="">{{ __('messages.medicines.all_manufacturers') }}</option>
                    @foreach ($manufacturers as $m)
                        <option value="{{ $m->id }}" @selected((string)($filters['manufacturer'] ?? '')===(string)$m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex items-center justify-between gap-3 mt-3 flex-wrap">
            <label class="flex items-center gap-2 text-sm text-brand-700 cursor-pointer select-none">
                <input type="checkbox" name="stock" value="in" @checked(($filters['stock'] ?? '')==='in')
                       class="rounded border-cream-400 text-brand-500 focus:ring-brand-400" onchange="this.form.submit()">
                {{ __('messages.medicines.in_stock') }}
            </label>
            <div class="flex items-center gap-2">
                <a href="{{ route('medicines.index') }}" class="btn btn-ghost btn-sm">{{ __('messages.common.reset') }}</a>
                <button class="btn btn-primary btn-sm"><x-icon name="filter" class="w-4 h-4" /> {{ __('messages.common.filter') }}</button>
            </div>
        </div>
    </form>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>{{ __('messages.medicines.brand_name') }}</th>
                        <th class="hidden md:table-cell">{{ __('messages.medicines.manufacturer') }}</th>
                        <th class="hidden sm:table-cell">{{ __('messages.medicines.dosage_form') }}</th>
                        <th class="text-right">{{ __('messages.medicines.unit_price') }}</th>
                        <th class="text-center">{{ __('messages.medicines.stock') }}</th>
                        <th class="text-right">{{ __('messages.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($medicines as $med)
                        <tr>
                            <td>
                                <a href="{{ route('medicines.show', $med) }}" class="group flex items-center gap-3">
                                    <span class="grid place-items-center w-9 h-9 rounded-lg shrink-0 {{ $med->type === 'herbal' ? 'bg-brand-100 text-brand-600' : 'bg-cream-100 text-amber-accent' }}">
                                        <x-icon name="pill" class="w-4 h-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-brand-800 group-hover:text-brand-600 truncate">{{ $med->brand_name }}</span>
                                        <span class="block text-xs text-brand-500/70 truncate">{{ $med->generic->name ?? '—' }}@if($med->strength) · {{ $med->strength }}@endif</span>
                                    </span>
                                </a>
                            </td>
                            <td class="hidden md:table-cell text-brand-600 text-sm">{{ $med->manufacturer->name ?? '—' }}</td>
                            <td class="hidden sm:table-cell">
                                <span class="badge badge-gray">{{ $med->dosage_form ?? '—' }}</span>
                            </td>
                            <td class="text-right font-semibold font-numeric text-brand-800">{{ money($med->unit_price) }}</td>
                            <td class="text-center">
                                @php $qty = (int) $med->stock_qty; @endphp
                                @if ($qty > (int) setting('low_stock_threshold', 10))
                                    <span class="badge badge-green font-numeric">{{ $qty }}</span>
                                @elseif ($qty > 0)
                                    <span class="badge badge-amber font-numeric">{{ $qty }}</span>
                                @else
                                    <span class="badge badge-gray">{{ __('messages.medicines.out_of_stock') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('medicines.show', $med) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100" title="{{ __('messages.common.view') }}"><x-icon name="eye" class="w-4 h-4" /></a>
                                    @role('admin,pharmacist')
                                        <a href="{{ route('medicines.edit', $med) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100" title="{{ __('messages.common.edit') }}"><x-icon name="edit" class="w-4 h-4" /></a>
                                    @endrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="pill" :title="__('messages.common.no_results')" :message="__('messages.medicines.subtitle')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$medicines" />
</div>
@endsection
