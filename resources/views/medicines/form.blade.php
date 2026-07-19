@extends('layouts.app')
@section('title', $medicine->exists ? __('messages.medicines.edit') : __('messages.medicines.add'))
@section('heading', $medicine->exists ? __('messages.medicines.edit') : __('messages.medicines.add'))

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <a href="{{ route('medicines.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <form method="POST" action="{{ $medicine->exists ? route('medicines.update', $medicine) : route('medicines.store') }}" class="card p-6 space-y-5">
        @csrf
        @if ($medicine->exists) @method('PUT') @endif

        <div>
            <label class="label">{{ __('messages.medicines.brand_name') }} <span class="text-clay-500">*</span></label>
            <input name="brand_name" value="{{ old('brand_name', $medicine->brand_name) }}" class="field" required autofocus>
            @error('brand_name')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.medicines.generic_name') }}</label>
                <input name="generic_name" value="{{ old('generic_name', $medicine->generic->name ?? '') }}" class="field" list="generics" autocomplete="off">
                <datalist id="generics">
                    @foreach ($generics as $g)<option value="{{ $g }}">@endforeach
                </datalist>
            </div>
            <div>
                <label class="label">{{ __('messages.medicines.manufacturer') }}</label>
                <input name="manufacturer_name" value="{{ old('manufacturer_name', $medicine->manufacturer->name ?? '') }}" class="field" list="manufacturers" autocomplete="off">
                <datalist id="manufacturers">
                    @foreach ($manufacturers as $m)<option value="{{ $m }}">@endforeach
                </datalist>
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="label">{{ __('messages.medicines.type') }} <span class="text-clay-500">*</span></label>
                <select name="type" class="field">
                    <option value="allopathic" @selected(old('type', $medicine->type)==='allopathic')>{{ __('messages.medicines.allopathic') }}</option>
                    <option value="herbal" @selected(old('type', $medicine->type)==='herbal')>{{ __('messages.medicines.herbal') }}</option>
                </select>
            </div>
            <div>
                <label class="label">{{ __('messages.medicines.dosage_form') }}</label>
                <input name="dosage_form" value="{{ old('dosage_form', $medicine->dosage_form) }}" class="field" placeholder="Tablet, Syrup…">
            </div>
            <div>
                <label class="label">{{ __('messages.medicines.strength') }}</label>
                <input name="strength" value="{{ old('strength', $medicine->strength) }}" class="field" placeholder="500 mg">
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="label">{{ __('messages.medicines.unit_price') }} <span class="text-clay-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-brand-400">{{ currency_symbol() }}</span>
                    <input name="unit_price" type="number" step="0.01" min="0" value="{{ old('unit_price', $medicine->unit_price) }}" class="field pl-8 font-numeric" required>
                </div>
                @error('unit_price')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">{{ __('messages.medicines.package_size') }}</label>
                <input name="package_size" value="{{ old('package_size', $medicine->package_size) }}" class="field" placeholder="10 x 10">
            </div>
            @if (barcode_enabled())
                <div>
                    <label class="label">{{ __('messages.medicines.barcode') }}</label>
                    <input name="barcode" value="{{ old('barcode', $medicine->barcode) }}" class="field font-numeric" placeholder="EAN-13">
                    @error('barcode')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
                </div>
            @endif
        </div>

        <div>
            <label class="label">{{ __('messages.medicines.package') }} <span class="text-brand-400 font-normal">({{ __('messages.common.optional') }})</span></label>
            <input name="package_container" value="{{ old('package_container', $medicine->package_container) }}" class="field" placeholder="100 ml bottle: ৳ 40.12">
        </div>

        <div class="flex items-center justify-end gap-3 pt-2 border-t border-cream-200">
            <a href="{{ route('medicines.index') }}" class="btn btn-ghost">{{ __('messages.common.cancel') }}</a>
            <button class="btn btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
        </div>
    </form>
</div>
@endsection
