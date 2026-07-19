@extends('layouts.app')
@section('title', $medicine->brand_name)
@section('heading', __('messages.medicines.details'))

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('medicines.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    {{-- Header card --}}
    <div class="card p-6">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="grid place-items-center w-14 h-14 rounded-2xl shrink-0 {{ $medicine->type === 'herbal' ? 'bg-brand-100 text-brand-600' : 'bg-cream-100 text-amber-accent' }}">
                    <x-icon name="pill" class="w-7 h-7" />
                </div>
                <div>
                    <h2 class="font-display text-2xl text-brand-900 leading-tight">{{ $medicine->brand_name }}</h2>
                    <p class="text-brand-600 mt-0.5">{{ $medicine->generic->name ?? '—' }}</p>
                    <div class="flex items-center gap-2 mt-3 flex-wrap">
                        <span class="badge {{ $medicine->type === 'herbal' ? 'badge-green' : 'badge-amber' }}">{{ $medicine->typeLabel() }}</span>
                        @if ($medicine->dosage_form)<span class="badge badge-gray">{{ $medicine->dosage_form }}</span>@endif
                        @if ($medicine->strength)<span class="badge badge-gray">{{ $medicine->strength }}</span>@endif
                    </div>
                </div>
            </div>
            @role('admin,pharmacist')
                <div class="flex items-center gap-2">
                    <a href="{{ route('medicines.edit', $medicine) }}" class="btn btn-ghost btn-sm"><x-icon name="edit" class="w-4 h-4" /> {{ __('messages.common.edit') }}</a>
                    <form method="POST" action="{{ route('medicines.destroy', $medicine) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm"><x-icon name="trash" class="w-4 h-4" /></button>
                    </form>
                </div>
            @endrole
        </div>

        {{-- Info grid --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-px bg-cream-200 rounded-xl overflow-hidden mt-6">
            @php
                $facts = [
                    ['messages.medicines.manufacturer', $medicine->manufacturer->name ?? '—'],
                    ['messages.medicines.unit_price', money($medicine->unit_price)],
                    ['messages.medicines.package', $medicine->package_size ?: '—'],
                    ['messages.medicines.stock', number_format($medicine->totalStock())],
                ];
            @endphp
            @foreach ($facts as [$labelKey, $value])
                <div class="bg-white p-4">
                    <p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __($labelKey) }}</p>
                    <p class="font-semibold text-brand-800 mt-1 font-numeric truncate">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        @if ($medicine->package_container)
            <p class="text-sm text-brand-500/80 mt-4"><span class="font-semibold text-brand-700">{{ __('messages.medicines.package') }}:</span> {{ $medicine->package_container }}</p>
        @endif

        @if (barcode_enabled() && $medicine->barcode)
            <div class="flex items-center gap-3 mt-4 p-3 rounded-xl bg-cream-50 border border-cream-200 w-fit">
                <x-icon name="barcode" class="w-6 h-6 text-brand-700" />
                <div>
                    <p class="text-[11px] uppercase tracking-wide text-brand-500/60 font-semibold">{{ __('messages.medicines.barcode') }}</p>
                    <p class="font-numeric font-semibold text-brand-800 tracking-widest">{{ $medicine->barcode }}</p>
                </div>
            </div>
        @endif
    </div>

    {{-- Batches --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between p-5 pb-3">
            <h3 class="font-display text-lg text-brand-900">{{ __('messages.medicines.batches') }}</h3>
            @role('admin,pharmacist')
                @if (Route::has('inventory.create'))
                    <a href="{{ route('inventory.create', ['medicine' => $medicine->id]) }}" class="btn btn-ghost btn-sm"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.inventory.add_stock') }}</a>
                @endif
            @endrole
        </div>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>{{ __('messages.inventory.batch_no') }}</th>
                        <th>{{ __('messages.inventory.expiry_date') }}</th>
                        <th class="text-right">{{ __('messages.inventory.purchase_price') }}</th>
                        <th class="text-right">{{ __('messages.inventory.sale_price') }}</th>
                        <th class="text-center">{{ __('messages.medicines.in_stock') }}</th>
                        <th class="text-center">{{ __('messages.common.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($medicine->batches as $batch)
                        <tr>
                            <td class="font-numeric font-medium">{{ $batch->batch_no ?? '—' }}</td>
                            <td class="font-numeric">{{ $batch->expiry_date?->format('d M Y') ?? '—' }}</td>
                            <td class="text-right font-numeric">{{ money($batch->purchase_price) }}</td>
                            <td class="text-right font-numeric font-semibold">{{ money($batch->sale_price) }}</td>
                            <td class="text-center font-numeric font-semibold">{{ $batch->quantity }}</td>
                            <td class="text-center">
                                @if ($batch->isExpired())
                                    <span class="badge badge-clay">{{ __('messages.inventory.expired') }}</span>
                                @elseif ($batch->isNearExpiry())
                                    <span class="badge badge-amber">{{ __('messages.inventory.near_expiry') }}</span>
                                @elseif ($batch->isLowStock())
                                    <span class="badge badge-amber">{{ __('messages.inventory.low') }}</span>
                                @else
                                    <span class="badge badge-green">{{ __('messages.inventory.good') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="box" :title="__('messages.medicines.no_batches')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
