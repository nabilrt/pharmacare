@props(['title', 'subtitle' => null])
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div>
        <h2 class="font-display text-2xl sm:text-3xl text-brand-900 leading-tight">{{ $title }}</h2>
        @if ($subtitle)
            <p class="text-brand-600/70 mt-1 text-sm">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex items-center gap-2 flex-wrap">{{ $actions }}</div>
    @endisset
</div>
