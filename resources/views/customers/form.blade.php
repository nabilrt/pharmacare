@extends('layouts.app')
@section('title', $customer->exists ? __('messages.customers.edit') : __('messages.customers.add'))
@section('heading', $customer->exists ? __('messages.customers.edit') : __('messages.customers.add'))

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="card p-6 space-y-5">
        @csrf
        @if ($customer->exists) @method('PUT') @endif

        <div>
            <label class="label">{{ __('messages.common.name') }} <span class="text-clay-500">*</span></label>
            <input name="name" value="{{ old('name', $customer->name) }}" class="field" required autofocus>
            @error('name')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.common.phone') }}</label>
                <input name="phone" value="{{ old('phone', $customer->phone) }}" class="field font-numeric">
            </div>
            <div>
                <label class="label">{{ __('messages.common.email') }}</label>
                <input name="email" type="email" value="{{ old('email', $customer->email) }}" class="field">
                @error('email')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label class="label">{{ __('messages.common.address') }}</label>
            <input name="address" value="{{ old('address', $customer->address) }}" class="field">
        </div>

        <div class="flex items-center justify-end gap-3 pt-2 border-t border-cream-200">
            <a href="{{ route('customers.index') }}" class="btn btn-ghost">{{ __('messages.common.cancel') }}</a>
            <button class="btn btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
        </div>
    </form>
</div>
@endsection
