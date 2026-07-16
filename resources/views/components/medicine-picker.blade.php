@props([
    'name' => 'medicine_id',        // hidden input name for the chosen id
    'selected' => null,             // preselected medicine model or null
    'onlyStock' => false,
    'placeholder' => null,
])
{{--
  Reusable async medicine search box.
  Dispatches a `medicine-selected` event with { id, name, generic, sale_price, stock, ... }.
--}}
<div x-data="medicinePicker({
        endpoint: '{{ route('medicines.search') }}',
        onlyStock: {{ $onlyStock ? 'true' : 'false' }},
        preset: {{ $selected ? \Illuminate\Support\Js::from([
            'id' => $selected->id,
            'name' => $selected->brand_name,
            'generic' => $selected->generic->name ?? null,
        ]) : 'null' }},
     })"
     class="relative" @click.outside="open = false">
    <input type="hidden" name="{{ $name }}" :value="chosen ? chosen.id : ''">

    <div class="relative">
        <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-brand-400 pointer-events-none" />
        <input type="text" x-model="q" @input.debounce.250ms="fetchResults()" @focus="open = true"
               x-ref="input"
               class="field pl-9"
               placeholder="{{ $placeholder ?? __('messages.pos.scan_or_search') }}"
               autocomplete="off">
        <button type="button" x-show="chosen" @click="clearChoice()" x-cloak
                class="absolute right-2 top-1/2 -translate-y-1/2 text-brand-400 hover:text-clay-500">
            <x-icon name="x" class="w-4 h-4" />
        </button>
    </div>

    {{-- Dropdown --}}
    <div x-show="open && (results.length || loading)" x-cloak x-transition
         class="absolute z-30 mt-1 w-full max-h-72 overflow-y-auto rounded-xl border border-cream-200 bg-white shadow-lg">
        <template x-if="loading">
            <div class="px-4 py-3 text-sm text-brand-500/70">{{ __('messages.common.loading') }}</div>
        </template>
        <template x-for="m in results" :key="m.id">
            <button type="button" @click="choose(m)"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2.5 hover:bg-cream-50 text-left border-b border-cream-100 last:border-0">
                <div class="min-w-0">
                    <div class="font-medium text-brand-800 truncate" x-text="m.name"></div>
                    <div class="text-xs text-brand-500/70 truncate">
                        <span x-text="m.generic || '—'"></span>
                        <span x-show="m.strength"> · <span x-text="m.strength"></span></span>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <div class="text-sm font-semibold text-brand-800 font-numeric" x-text="'{{ currency_symbol() }} ' + window.bnDigits(m.sale_price.toFixed(2))"></div>
                    <div class="text-[11px] font-numeric" :class="m.stock > 0 ? 'text-brand-600' : 'text-clay-500'"
                         x-text="m.stock > 0 ? (window.bnDigits(m.stock) + ' {{ __('messages.pos.in_stock') }}') : '{{ __('messages.pos.no_stock') }}'"></div>
                </div>
            </button>
        </template>
        <template x-if="!loading && q.length >= 1 && results.length === 0">
            <div class="px-4 py-3 text-sm text-brand-500/70">{{ __('messages.common.no_results') }}</div>
        </template>
    </div>
</div>

@once
@push('scripts')
<script>
    function medicinePicker(cfg) {
        return {
            q: '',
            results: [],
            open: false,
            loading: false,
            chosen: cfg.preset || null,
            init() {
                if (this.chosen) { this.q = this.chosen.name; }
            },
            async fetchResults() {
                if (this.q.trim().length < 1) { this.results = []; return; }
                this.loading = true; this.open = true;
                try {
                    const url = new URL(cfg.endpoint, window.location.origin);
                    url.searchParams.set('q', this.q.trim());
                    if (cfg.onlyStock) url.searchParams.set('in_stock', '1');
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    this.results = await res.json();
                } catch (e) { this.results = []; }
                this.loading = false;
            },
            choose(m) {
                this.chosen = m;
                this.q = m.name;
                this.open = false;
                this.results = [];
                this.$dispatch('medicine-selected', m);
            },
            clearChoice() {
                this.chosen = null; this.q = ''; this.results = [];
                this.$dispatch('medicine-cleared');
                this.$refs.input.focus();
            },
        };
    }
</script>
@endpush
@endonce
