@extends('layouts.app')
@section('title', $user->exists ? __('messages.users.edit') : __('messages.users.add'))
@section('heading', $user->exists ? __('messages.users.edit') : __('messages.users.add'))

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card p-6 space-y-5">
        @csrf
        @if ($user->exists) @method('PUT') @endif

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

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="label">{{ __('messages.common.phone') }}</label>
                <input name="phone" value="{{ old('phone', $user->phone) }}" class="field font-numeric">
            </div>
            <div>
                <label class="label">{{ __('messages.users.role') }} <span class="text-clay-500">*</span></label>
                <select name="role" class="field">
                    @foreach (\App\Models\User::ROLES as $role)
                        <option value="{{ $role }}" @selected(old('role', $user->role)===$role)>{{ __('roles.'.$role) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">{{ __('messages.settings.general') }}</label>
                <select name="locale" class="field">
                    <option value="en" @selected(old('locale', $user->locale)==='en')>English</option>
                    <option value="bn" @selected(old('locale', $user->locale)==='bn')>বাংলা</option>
                </select>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('messages.users.password') }} @if($user->exists)<span class="text-brand-400 font-normal">({{ __('messages.users.leave_blank') }})</span>@else<span class="text-clay-500">*</span>@endif</label>
                <input name="password" type="password" class="field" autocomplete="new-password" @if(!$user->exists) required @endif>
                @error('password')<p class="mt-1 text-sm text-clay-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">{{ __('messages.users.password_confirm') }}</label>
                <input name="password_confirmation" type="password" class="field" autocomplete="new-password">
            </div>
        </div>

        <label class="flex items-center gap-2.5 cursor-pointer select-none">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))
                   class="rounded border-cream-400 text-brand-500 focus:ring-brand-400 w-5 h-5">
            <span class="text-sm text-brand-700">{{ __('messages.common.active') }}</span>
        </label>

        <div class="flex items-center justify-end gap-3 pt-2 border-t border-cream-200">
            <a href="{{ route('users.index') }}" class="btn btn-ghost">{{ __('messages.common.cancel') }}</a>
            <button class="btn btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
        </div>
    </form>
</div>
@endsection
