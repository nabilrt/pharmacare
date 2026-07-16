@extends('layouts.app')
@section('title', __('messages.nav.profile'))
@section('heading', __('messages.nav.profile'))

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div class="card p-6 flex items-center gap-4">
        <div class="grid place-items-center w-16 h-16 rounded-2xl bg-brand-500 text-white text-xl font-bold">{{ $user->initials() }}</div>
        <div>
            <h2 class="font-display text-2xl text-brand-900">{{ $user->name }}</h2>
            <span class="badge badge-green mt-1">{{ $user->roleLabel() }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="card p-6 space-y-5">
        @csrf @method('PUT')

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.common.name') }} <span class="text-clay-500">*</span></label>
                <input name="name" value="{{ old('name', $user->name) }}" class="field" required>
                @error('name')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">{{ __('messages.common.email') }} <span class="text-clay-500">*</span></label>
                <input name="email" type="email" value="{{ old('email', $user->email) }}" class="field font-numeric" required>
                @error('email')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.common.phone') }}</label>
                <input name="phone" value="{{ old('phone', $user->phone) }}" class="field font-numeric">
            </div>
            <div>
                <label class="label">{{ __('messages.settings.general') }} ({{ __('messages.nav.settings') }})</label>
                <select name="locale" class="field">
                    <option value="en" @selected($user->locale==='en')>English</option>
                    <option value="bn" @selected($user->locale==='bn')>বাংলা</option>
                </select>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-cream-200">
            <div>
                <label class="label">{{ __('messages.users.password') }} <span class="text-brand-400 font-normal">({{ __('messages.users.leave_blank') }})</span></label>
                <input name="password" type="password" class="field" autocomplete="new-password">
                @error('password')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">{{ __('messages.users.password_confirm') }}</label>
                <input name="password_confirmation" type="password" class="field" autocomplete="new-password">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <button class="btn btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
        </div>
    </form>
</div>
@endsection
