@props([
    'label' => '',
    'value' => '',
    'icon' => 'circle',
    'tone' => 'brand',       // brand | amber | clay | slate
    'sub' => null,
    'trend' => null,         // e.g. '+12%'
    'trendUp' => true,
])
@php
    $tones = [
        'brand' => ['text-brand-600', 'bg-brand-100', 'text-brand-700'],
        'amber' => ['text-amber-accent', 'bg-amber-soft', 'text-[#8a5e12]'],
        'clay'  => ['text-clay-500', 'bg-clay-500/10', 'text-clay-600'],
        'slate' => ['text-brand-700', 'bg-cream-200', 'text-brand-700'],
    ];
    [$accent, $iconBg, $iconColor] = $tones[$tone] ?? $tones['brand'];
@endphp
<div {{ $attributes->merge(['class' => 'card card-lift stat-tile p-5 '.$accent]) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-500/60">{{ $label }}</p>
            <p class="font-display text-2xl sm:text-[1.7rem] text-brand-900 mt-1.5 font-numeric leading-none">{{ $value }}</p>
            @if ($sub)
                <p class="text-xs text-brand-500/70 mt-2 font-numeric">{{ $sub }}</p>
            @endif
        </div>
        <div class="grid place-items-center w-11 h-11 rounded-xl {{ $iconBg }} {{ $iconColor }} shrink-0">
            <x-icon name="{{ $icon }}" class="w-[22px] h-[22px]" />
        </div>
    </div>
    @if ($trend)
        <div class="mt-3 flex items-center gap-1 text-xs font-semibold {{ $trendUp ? 'text-brand-600' : 'text-clay-500' }}">
            <x-icon name="{{ $trendUp ? 'trending-up' : 'trending-down' }}" class="w-4 h-4" />
            <span>{{ $trend }}</span>
        </div>
    @endif
</div>
