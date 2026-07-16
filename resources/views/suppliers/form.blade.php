@extends('layouts.app')
@section('title', $supplier->exists ? __('messages.suppliers.edit') : __('messages.suppliers.add'))
@section('heading', $supplier->exists ? __('messages.suppliers.edit') : __('messages.suppliers.add'))

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <a href="{{ route('suppliers.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="card p-6 space-y-5">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.common.name') }} <span class="text-clay-500">*</span></label>
                <input name="name" value="{{ old('name', $supplier->name) }}" class="field" required autofocus>
                @error('name')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">{{ __('messages.common.company') }}</label>
                <input name="company" value="{{ old('company', $supplier->company) }}" class="field">
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.common.phone') }}</label>
                <input name="phone" value="{{ old('phone', $supplier->phone) }}" class="field font-numeric">
            </div>
            <div>
                <label class="label">{{ __('messages.common.email') }}</label>
                <input name="email" type="email" value="{{ old('email', $supplier->email) }}" class="field">
                @error('email')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="label">{{ __('messages.common.address') }}</label>
            <input name="address" value="{{ old('address', $supplier->address) }}" class="field">
        </div>

        <div class="sm:w-1/2">
            <label class="label">{{ __('messages.suppliers.opening_balance') }}</label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-brand-400">{{ currency_symbol() }}</span>
                <input name="opening_balance" type="number" step="0.01" value="{{ old('opening_balance', $supplier->opening_balance) }}" class="field pl-8 font-numeric">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2 border-t border-cream-200">
            <a href="{{ route('suppliers.index') }}" class="btn btn-ghost">{{ __('messages.common.cancel') }}</a>
            <button class="btn btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
        </div>
    </form>
</div>
@endsection
