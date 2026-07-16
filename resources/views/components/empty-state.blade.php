@props(['icon' => 'package', 'title' => null, 'message' => null])
<div class="flex flex-col items-center justify-center text-center py-14 px-6">
    <div class="grid place-items-center w-16 h-16 rounded-2xl bg-cream-100 text-brand-300 mb-4">
        <x-icon name="{{ $icon }}" class="w-8 h-8" />
    </div>
    <p class="font-display text-lg text-brand-800">{{ $title ?? __('messages.common.no_data') }}</p>
    @if ($message)
        <p class="text-sm text-brand-500/70 mt-1 max-w-sm">{{ $message }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
