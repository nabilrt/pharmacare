@extends('layouts.app')
@section('title', __('messages.users.title'))
@section('heading', __('messages.users.title'))

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <x-page-header :title="__('messages.users.title')" :subtitle="__('messages.users.subtitle')">
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.users.add') }}</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card p-3 flex gap-2">
        <div class="relative flex-1">
            <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400" />
            <input name="q" value="{{ $filters['q'] ?? '' }}" class="field pl-9" placeholder="{{ __('messages.common.search') }}…">
        </div>
        <select name="role" class="field sm:w-48" onchange="this.form.submit()">
            <option value="">{{ __('messages.common.all') }}</option>
            @foreach (\App\Models\User::ROLES as $role)
                <option value="{{ $role }}" @selected(($filters['role'] ?? '')===$role)>{{ __('roles.'.$role) }}</option>
            @endforeach
        </select>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr>
                    <th>{{ __('messages.common.name') }}</th>
                    <th class="hidden sm:table-cell">{{ __('messages.common.email') }}</th>
                    <th class="text-center">{{ __('messages.users.role') }}</th>
                    <th class="text-center">{{ __('messages.common.status') }}</th>
                    <th class="text-right">{{ __('messages.common.actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid place-items-center w-9 h-9 rounded-full bg-brand-500 text-white text-xs font-bold shrink-0">{{ $u->initials() }}</span>
                                    <div>
                                        <div class="font-semibold text-brand-800">{{ $u->name }}</div>
                                        <div class="text-xs text-brand-500/70 font-numeric sm:hidden">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden sm:table-cell text-brand-600 text-sm font-numeric">{{ $u->email }}</td>
                            <td class="text-center">
                                @php $rc = ['admin'=>'badge-green','pharmacist'=>'badge-amber','cashier'=>'badge-gray'][$u->role] ?? 'badge-gray'; @endphp
                                <span class="badge {{ $rc }}">{{ $u->roleLabel() }}</span>
                            </td>
                            <td class="text-center">
                                @if ($u->is_active)<span class="badge badge-green">{{ __('messages.common.active') }}</span>
                                @else<span class="badge badge-clay">{{ __('messages.common.inactive') }}</span>@endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('users.edit', $u) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100"><x-icon name="edit" class="w-4 h-4" /></a>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
                                            @csrf @method('DELETE')
                                            <button class="grid place-items-center w-8 h-8 rounded-lg text-clay-500 hover:bg-clay-500/10"><x-icon name="trash" class="w-4 h-4" /></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state icon="users" :title="__('messages.common.no_results')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$users" />
</div>
@endsection
