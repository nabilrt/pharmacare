@props(['paginator'])

@if ($paginator->hasPages())
    <div class="flex items-center justify-between gap-4 flex-wrap mt-4 px-1">
        <p class="text-sm text-brand-500/70">
            {{ __('messages.common.showing') }}
            <span class="font-numeric font-semibold text-brand-700">{{ $paginator->firstItem() }}</span>–<span class="font-numeric font-semibold text-brand-700">{{ $paginator->lastItem() }}</span>
            {{ __('messages.common.of') }}
            <span class="font-numeric font-semibold text-brand-700">{{ number_format($paginator->total()) }}</span>
            {{ __('messages.common.results') }}
        </p>
        <div class="flex items-center gap-1">
            {{-- Prev --}}
            @if ($paginator->onFirstPage())
                <span class="grid place-items-center w-9 h-9 rounded-lg text-cream-400 cursor-not-allowed"><x-icon name="chevron-left" class="w-4 h-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="grid place-items-center w-9 h-9 rounded-lg text-brand-700 hover:bg-cream-100 border border-cream-200"><x-icon name="chevron-left" class="w-4 h-4" /></a>
            @endif

            @foreach ($paginator->onEachSide(1)->links()->elements as $element)
                @if (is_string($element))
                    <span class="grid place-items-center w-9 h-9 text-brand-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="grid place-items-center min-w-9 h-9 px-2 rounded-lg bg-brand-500 text-white font-semibold font-numeric text-sm">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="grid place-items-center min-w-9 h-9 px-2 rounded-lg text-brand-700 hover:bg-cream-100 border border-cream-200 font-numeric text-sm">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="grid place-items-center w-9 h-9 rounded-lg text-brand-700 hover:bg-cream-100 border border-cream-200"><x-icon name="chevron-right" class="w-4 h-4" /></a>
            @else
                <span class="grid place-items-center w-9 h-9 rounded-lg text-cream-400 cursor-not-allowed"><x-icon name="chevron-right" class="w-4 h-4" /></span>
            @endif
        </div>
    </div>
@endif
