@extends('layouts.app')
@section('title', __('messages.activity.title'))
@section('heading', __('messages.activity.title'))

@section('content')
@php
    $actionTone = [
        'created' => 'badge-green', 'sale' => 'badge-green', 'purchase' => 'badge-amber',
        'updated' => 'badge-gray', 'login' => 'badge-gray', 'logout' => 'badge-gray',
        'deleted' => 'badge-clay',
    ];
    $actionIcon = [
        'created' => 'plus', 'updated' => 'edit', 'deleted' => 'trash',
        'sale' => 'receipt', 'purchase' => 'truck', 'login' => 'logout', 'logout' => 'logout',
    ];
@endphp
<div class="max-w-4xl mx-auto space-y-5">
    <x-page-header :title="__('messages.activity.title')" :subtitle="__('messages.activity.subtitle')" />

    <form method="GET" class="card p-3">
        <select name="action" class="field sm:w-64" onchange="this.form.submit()">
            <option value="">{{ __('messages.common.all') }} {{ __('messages.activity.action') }}</option>
            @foreach ($actions as $a)
                <option value="{{ $a }}" @selected(($filters['action'] ?? '')===$a)>{{ ucfirst($a) }}</option>
            @endforeach
        </select>
    </form>

    <div class="card p-2">
        <div class="divide-y divide-cream-100">
            @forelse ($logs as $log)
                <div class="flex items-start gap-3 p-3">
                    <div class="grid place-items-center w-9 h-9 rounded-lg bg-cream-100 text-brand-600 shrink-0">
                        <x-icon name="{{ $actionIcon[$log->action] ?? 'activity' }}" class="w-4 h-4" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="badge {{ $actionTone[$log->action] ?? 'badge-gray' }}">{{ ucfirst($log->action) }}</span>
                            <span class="text-sm text-brand-800">{{ $log->description }}</span>
                        </div>
                        <div class="text-xs text-brand-500/60 mt-1 flex items-center gap-2 flex-wrap font-numeric">
                            <span>{{ $log->user->name ?? '—' }}</span>
                            <span>·</span>
                            <span>{{ $log->created_at->format('d M Y, g:i A') }}</span>
                            @if ($log->ip_address)<span>·</span><span>{{ $log->ip_address }}</span>@endif
                        </div>
                    </div>
                </div>
            @empty
                <x-empty-state icon="activity" :title="__('messages.common.no_data')" />
            @endforelse
        </div>
    </div>

    <x-pagination :paginator="$logs" />
</div>
@endsection
