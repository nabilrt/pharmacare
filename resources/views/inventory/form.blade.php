@extends('layouts.app')
@section('title', $batch->exists ? __('messages.inventory.adjust') : __('messages.inventory.add_stock'))
@section('heading', $batch->exists ? __('messages.inventory.adjust') : __('messages.inventory.add_stock'))

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <a href="{{ route('inventory.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <form method="POST" action="{{ $batch->exists ? route('inventory.update', $batch) : route('inventory.store') }}" class="card p-6 space-y-5">
        @csrf
        @if ($batch->exists) @method('PUT') @endif

        <div>
            <label class="label">{{ __('messages.nav.medicines') }} <span class="text-clay-500">*</span></label>
            @if ($batch->exists || $medicine)
                {{-- Locked medicine (editing or preselected) --}}
                <input type="hidden" name="medicine_id" value="{{ $medicine->id }}">
                <div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-cream-50 border border-cream-200">
                    <div class="grid place-items-center w-9 h-9 rounded-lg bg-brand-100 text-brand-600"><x-icon name="pill" class="w-4 h-4" /></div>
                    <div>
                        <div class="font-semibold text-brand-800">{{ $medicine->brand_name }}</div>
                        <div class="text-xs text-brand-500/70">{{ $medicine->generic->name ?? '' }}</div>
                    </div>
                </div>
            @else
                <x-medicine-picker name="medicine_id" />
                @error('medicine_id')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            @endif
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.inventory.batch_no') }}</label>
                <input name="batch_no" value="{{ old('batch_no', $batch->batch_no) }}" class="field font-numeric" placeholder="B1024">
            </div>
            <div>
                <label class="label">{{ __('messages.inventory.expiry_date') }}</label>
                <input name="expiry_date" type="date" value="{{ old('expiry_date', $batch->expiry_date?->format('Y-m-d')) }}" class="field font-numeric">
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="label">{{ __('messages.common.quantity') }} <span class="text-clay-500">*</span></label>
                <input name="quantity" type="number" min="0" value="{{ old('quantity', $batch->quantity) }}" class="field font-numeric" required>
                @error('quantity')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">{{ __('messages.inventory.purchase_price') }} <span class="text-clay-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-brand-400">{{ currency_symbol() }}</span>
                    <input name="purchase_price" type="number" step="0.01" min="0" value="{{ old('purchase_price', $batch->purchase_price) }}" class="field pl-8 font-numeric" required>
                </div>
            </div>
            <div>
                <label class="label">{{ __('messages.inventory.sale_price') }} <span class="text-clay-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-brand-400">{{ currency_symbol() }}</span>
                    <input name="sale_price" type="number" step="0.01" min="0" value="{{ old('sale_price', $batch->sale_price) }}" class="field pl-8 font-numeric" required>
                </div>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.inventory.supplier') }}</label>
                <select name="supplier_id" class="field">
                    <option value="">{{ __('messages.common.select') }}</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected(old('supplier_id', $batch->supplier_id)==$s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">{{ __('messages.inventory.reorder_level') }}</label>
                <input name="reorder_level" type="number" min="0" value="{{ old('reorder_level', $batch->reorder_level) }}" class="field font-numeric">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2 border-t border-cream-200">
            <a href="{{ route('inventory.index') }}" class="btn btn-ghost">{{ __('messages.common.cancel') }}</a>
            <button class="btn btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
        </div>
    </form>
</div>
@endsection
