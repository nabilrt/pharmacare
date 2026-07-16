@php $current = app()->getLocale(); @endphp
<div class="inline-flex items-center rounded-lg border border-cream-300 bg-white p-0.5 text-sm shadow-sm">
    <a href="{{ route('locale.switch', 'en') }}"
       class="px-2.5 py-1 rounded-md font-semibold transition {{ $current === 'en' ? 'bg-brand-500 text-white shadow-sm' : 'text-brand-600 hover:bg-cream-100' }}">
        EN
    </a>
    <a href="{{ route('locale.switch', 'bn') }}"
       class="px-2.5 py-1 rounded-md font-semibold transition {{ $current === 'bn' ? 'bg-brand-500 text-white shadow-sm' : 'text-brand-600 hover:bg-cream-100' }}"
       style="font-family:'Hind Siliguri',sans-serif;">
        বাংলা
    </a>
</div>
