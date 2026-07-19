@extends('layouts.app')
@section('title', __('messages.pos.title'))
@section('heading', __('messages.pos.title'))

@push('head')
<meta name="vat-percent" content="{{ (float) setting('vat_percent', 0) }}">
@endpush

@section('content')
<div class="max-w-[1400px] mx-auto" x-data="pos({
        searchUrl: '{{ route('medicines.search') }}',
        barcodeUrl: '{{ route('medicines.barcode') }}',
        saleUrl: '{{ route('pos.sale') }}',
        drawerUrl: '{{ route('pos.drawer') }}',
        drawerEnabled: {{ $drawerEnabled ? 'true' : 'false' }},
        barcodeEnabled: {{ $barcodeEnabled ? 'true' : 'false' }},
        vat: {{ (float) setting('vat_percent', 0) }},
        currency: '{{ currency_symbol() }}',
     })">
    <div class="grid lg:grid-cols-5 gap-5">

        {{-- LEFT: scan + search + results --}}
        <div class="lg:col-span-3 space-y-4">
            {{-- Search / scanner input --}}
            <div class="card p-4">
                <div class="flex items-center gap-2 mb-2">
                    @if ($barcodeEnabled)
                        <span class="badge badge-green"><x-icon name="scan" class="w-3.5 h-3.5" /> {{ __('messages.pos.scanner_ready') }}</span>
                        <span class="text-xs text-brand-500/60">{{ __('messages.settings.barcode_help') }}</span>
                    @else
                        <span class="text-xs text-brand-500/60">{{ __('messages.pos.search_hint') }}</span>
                    @endif
                </div>
                <div class="relative">
                    <x-icon name="{{ $barcodeEnabled ? 'barcode' : 'search' }}" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-brand-500" />
                    <input x-ref="scan" x-model="query"
                           @keydown.enter.prevent="handleEnter()"
                           @input.debounce.250ms="query.length && !isBarcode(query) ? search() : null"
                           type="text" class="field pl-11 text-lg !py-3"
                           placeholder="{{ $barcodeEnabled ? __('messages.pos.scan_or_search') : __('messages.pos.search_only') }}" autocomplete="off" autofocus>
                    <span x-show="loading" x-cloak class="absolute right-3 top-1/2 -translate-y-1/2 text-brand-400 text-sm">{{ __('messages.common.loading') }}</span>
                </div>
                <p x-show="notFound" x-cloak class="mt-2 text-sm text-clay-600">{{ $barcodeEnabled ? __('messages.pos.not_found') : __('messages.common.no_results') }}</p>
            </div>

            {{-- Results grid --}}
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3" x-show="results.length" x-cloak>
                <template x-for="m in results" :key="m.id">
                    <button type="button" @click="addToCart(m)"
                            class="card card-lift p-3 text-left disabled:opacity-50"
                            :disabled="m.stock <= 0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-brand-800 truncate" x-text="m.name"></div>
                                <div class="text-xs text-brand-500/70 truncate" x-text="(m.generic||'') + (m.strength ? ' · '+m.strength : '')"></div>
                            </div>
                            <div class="grid place-items-center w-8 h-8 rounded-lg bg-brand-100 text-brand-600 shrink-0"><x-icon name="pill" class="w-4 h-4" /></div>
                        </div>
                        <div class="flex items-center justify-between mt-3">
                            <span class="font-display text-lg text-brand-900 font-numeric" x-text="fmt(m.sale_price)"></span>
                            <span class="text-[11px] font-numeric px-2 py-0.5 rounded-full"
                                  :class="m.stock > 0 ? 'bg-brand-100 text-brand-700' : 'bg-cream-200 text-brand-500'"
                                  x-text="m.stock > 0 ? (window.bnDigits(m.stock) + ' {{ __('messages.pos.in_stock') }}') : '{{ __('messages.pos.no_stock') }}'"></span>
                        </div>
                    </button>
                </template>
            </div>

            <div x-show="!results.length && !query" class="card">
                @if ($barcodeEnabled)
                    <x-empty-state icon="scan" :title="__('messages.pos.scan_or_search')" :message="__('messages.settings.barcode_help')" />
                @else
                    <x-empty-state icon="search" :title="__('messages.pos.search_only')" :message="__('messages.pos.search_hint')" />
                @endif
            </div>
        </div>

        {{-- RIGHT: cart --}}
        <div class="lg:col-span-2">
            <div class="card sticky top-20 flex flex-col" style="max-height: calc(100vh - 6rem)">
                <div class="flex items-center justify-between p-4 border-b border-cream-200">
                    <h3 class="font-display text-lg text-brand-900 flex items-center gap-2"><x-icon name="cart" class="w-5 h-5 text-brand-600" /> {{ __('messages.pos.cart') }}</h3>
                    <button type="button" @click="clearCart()" x-show="cart.length" x-cloak class="text-sm text-clay-500 hover:text-clay-700">{{ __('messages.pos.clear') }}</button>
                </div>

                {{-- Items --}}
                <div class="flex-1 overflow-y-auto p-3 space-y-2 min-h-[120px]">
                    <template x-for="(item, i) in cart" :key="item.id">
                        <div class="flex items-center gap-2 p-2 rounded-xl hover:bg-cream-50">
                            <div class="min-w-0 flex-1">
                                <div class="font-medium text-brand-800 text-sm truncate" x-text="item.name"></div>
                                <div class="text-xs text-brand-500/70 font-numeric" x-text="fmt(item.price) + ' × ' + window.bnDigits(item.qty)"></div>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="dec(i)" class="grid place-items-center w-7 h-7 rounded-lg bg-cream-100 text-brand-600 hover:bg-cream-200"><x-icon name="minus" class="w-3.5 h-3.5" /></button>
                                <input type="number" min="1" x-model.number="item.qty" @change="clampQty(i)" class="w-12 text-center field !py-1 font-numeric">
                                <button type="button" @click="inc(i)" class="grid place-items-center w-7 h-7 rounded-lg bg-cream-100 text-brand-600 hover:bg-cream-200"><x-icon name="plus" class="w-3.5 h-3.5" /></button>
                            </div>
                            <div class="w-20 text-right font-numeric font-semibold text-brand-800 text-sm" x-text="fmt(item.price * item.qty)"></div>
                            <button type="button" @click="removeItem(i)" class="text-clay-400 hover:text-clay-600"><x-icon name="x" class="w-4 h-4" /></button>
                        </div>
                    </template>
                    <div x-show="!cart.length" class="text-center py-10 text-brand-500/60 text-sm">
                        <x-icon name="cart" class="w-10 h-10 mx-auto mb-2 text-brand-200" />
                        {{ __('messages.pos.empty_cart') }}
                    </div>
                </div>

                {{-- Checkout --}}
                <div class="border-t border-cream-200 p-4 space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <select x-model="customerId" class="field !py-2 text-sm">
                            <option value="">{{ __('messages.pos.walk_in') }}</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <div class="relative">
                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-brand-400 text-xs">{{ currency_symbol() }}</span>
                            <input type="number" step="0.01" min="0" x-model.number="discount" class="field !py-2 pl-6 text-sm font-numeric" placeholder="{{ __('messages.pos.add_discount') }}">
                        </div>
                    </div>

                    {{-- Totals --}}
                    <div class="space-y-1 text-sm">
                        <div class="flex justify-between"><span class="text-brand-600">{{ __('messages.common.subtotal') }}</span><span class="font-numeric" x-text="fmt(subtotal())"></span></div>
                        <div class="flex justify-between" x-show="discount > 0"><span class="text-brand-600">{{ __('messages.common.discount') }}</span><span class="font-numeric text-clay-600" x-text="'−'+fmt(discount)"></span></div>
                        <div class="flex justify-between" x-show="vat > 0"><span class="text-brand-600">{{ __('messages.common.vat') }} (<span x-text="vat"></span>%)</span><span class="font-numeric" x-text="fmt(tax())"></span></div>
                        <div class="flex justify-between items-center pt-1.5 border-t border-cream-200">
                            <span class="font-semibold text-brand-800">{{ __('messages.common.grand_total') }}</span>
                            <span class="font-display text-2xl text-brand-900 font-numeric" x-text="fmt(total())"></span>
                        </div>
                    </div>

                    {{-- Payment method --}}
                    <div class="grid grid-cols-4 gap-1.5">
                        @foreach (['cash' => 'cash', 'card' => 'credit-card', 'mobile' => 'phone', 'due' => 'clock'] as $method => $icon)
                            <button type="button" @click="paymentMethod = '{{ $method }}'"
                                    :class="paymentMethod === '{{ $method }}' ? 'bg-brand-500 text-white border-brand-500' : 'bg-white text-brand-600 border-cream-300'"
                                    class="flex flex-col items-center gap-1 py-2 rounded-lg border text-xs font-medium transition">
                                <x-icon name="{{ $icon }}" class="w-4 h-4" />
                                {{ __('messages.pos.'.$method) }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Paid (for due) --}}
                    <div x-show="paymentMethod === 'due'" x-cloak>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-brand-400 text-sm">{{ currency_symbol() }}</span>
                            <input type="number" step="0.01" min="0" x-model.number="paid" class="field pl-8 font-numeric" placeholder="{{ __('messages.pos.amount_paid') }}">
                        </div>
                    </div>

                    <button type="button" @click="complete()" :disabled="!cart.length || processing"
                            class="btn btn-primary w-full !py-3 text-base disabled:opacity-50">
                        <span x-show="!processing"><x-icon name="check-circle" class="w-5 h-5" /> {{ __('messages.pos.complete_sale') }}</span>
                        <span x-show="processing" x-cloak>{{ __('messages.common.loading') }}</span>
                    </button>
                    @if ($drawerEnabled)
                        <button type="button" @click="openDrawer(true)" class="btn btn-ghost w-full btn-sm">
                            <x-icon name="wallet" class="w-4 h-4" /> {{ __('messages.pos.open_drawer') }}
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Success modal --}}
    <div x-show="lastSale" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4" style="background:rgba(10,28,22,.55)">
        <div class="card p-6 w-full max-w-sm text-center animate-rise" @click.outside="">
            <div class="grid place-items-center w-16 h-16 rounded-full bg-brand-100 text-brand-600 mx-auto mb-4"><x-icon name="check-circle" class="w-9 h-9" /></div>
            <h3 class="font-display text-2xl text-brand-900">{{ __('messages.pos.sale_complete') }}</h3>
            <p class="text-brand-600 mt-1 font-numeric" x-text="lastSale?.invoice_no"></p>
            <p class="font-display text-3xl text-brand-900 font-numeric my-3" x-text="lastSale ? fmt(lastSale.total) : ''"></p>
            <div class="grid grid-cols-2 gap-2 mt-4">
                <button type="button" @click="printReceipt()" class="btn btn-ghost"><x-icon name="print" class="w-4 h-4" /> {{ __('messages.pos.print_receipt') }}</button>
                <button type="button" @click="newSale()" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('messages.pos.new_sale') }}</button>
            </div>
        </div>
    </div>

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-xl bg-brand-800 text-cream-50 text-sm shadow-lift" x-text="toast"></div>
</div>
@endsection

@push('scripts')
<script>
    function pos(cfg) {
        return {
            query: '', results: [], loading: false, notFound: false,
            cart: [], customerId: '', discount: 0, paid: 0,
            paymentMethod: 'cash', vat: cfg.vat || 0,
            processing: false, lastSale: null, toast: '',
            _toastTimer: null,

            init() { this.$nextTick(() => this.$refs.scan?.focus()); },

            // With the scanner off, a numeric query is just a normal search term.
            isBarcode(q) { return cfg.barcodeEnabled && /^\d{6,}$/.test(q.trim()); },

            async handleEnter() {
                const q = this.query.trim();
                if (!q) return;
                if (this.isBarcode(q)) { await this.scanBarcode(q); return; }
                await this.search();
                if (this.results.length === 1) this.addToCart(this.results[0]);
            },

            async scanBarcode(code) {
                this.loading = true; this.notFound = false;
                try {
                    const url = new URL(cfg.barcodeUrl, location.origin);
                    url.searchParams.set('code', code);
                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.found) { this.addToCart(data.medicine); this.query = ''; this.results = []; }
                        else this.notFound = true;
                    } else this.notFound = true;
                } catch (e) { this.notFound = true; }
                this.loading = false;
            },

            async search() {
                const q = this.query.trim();
                if (q.length < 1) { this.results = []; return; }
                this.loading = true; this.notFound = false;
                try {
                    const url = new URL(cfg.searchUrl, location.origin);
                    url.searchParams.set('q', q);
                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                    this.results = await res.json();
                } catch (e) { this.results = []; }
                this.loading = false;
            },

            addToCart(m) {
                if (m.stock <= 0) { this.showToast('{{ __('messages.pos.no_stock') }}'); return; }
                const existing = this.cart.find(it => it.id === m.id);
                if (existing) {
                    if (existing.qty + 1 > m.stock) { this.showToast('{{ __('messages.pos.insufficient_stock') }}'); return; }
                    existing.qty++;
                } else {
                    this.cart.push({ id: m.id, name: m.name, price: m.sale_price || m.unit_price, qty: 1, stock: m.stock });
                }
                this.query = ''; this.results = []; this.notFound = false;
                this.$refs.scan?.focus();
            },
            inc(i) { const it = this.cart[i]; if (it.qty + 1 > it.stock) { this.showToast('{{ __('messages.pos.insufficient_stock') }}'); return; } it.qty++; },
            dec(i) { const it = this.cart[i]; if (it.qty > 1) it.qty--; else this.removeItem(i); },
            clampQty(i) { const it = this.cart[i]; it.qty = Math.max(1, Math.min(parseInt(it.qty)||1, it.stock)); },
            removeItem(i) { this.cart.splice(i, 1); },
            clearCart() { this.cart = []; this.discount = 0; this.paid = 0; },

            subtotal() { return this.cart.reduce((s, it) => s + it.price * it.qty, 0); },
            taxable() { return Math.max(0, this.subtotal() - (this.discount || 0)); },
            tax() { return +(this.taxable() * this.vat / 100).toFixed(2); },
            total() { return this.taxable() + this.tax(); },

            async complete() {
                if (!this.cart.length || this.processing) return;
                this.processing = true;
                try {
                    const payload = {
                        customer_id: this.customerId || null,
                        payment_method: this.paymentMethod,
                        discount: this.discount || 0,
                        paid: this.paymentMethod === 'due' ? (this.paid || 0) : this.total(),
                        items: this.cart.map(it => ({ medicine_id: it.id, quantity: it.qty, price: it.price })),
                        ajax: 1,
                    };
                    const res = await fetch(cfg.saleUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify(payload),
                    });
                    if (!res.ok) {
                        const err = await res.json().catch(() => ({}));
                        this.showToast(err.message || '{{ __('messages.pos.insufficient_stock') }}');
                        this.processing = false; return;
                    }
                    const data = await res.json();
                    this.lastSale = data;
                    // Auto-open drawer for cash sales.
                    if (cfg.drawerEnabled && this.paymentMethod === 'cash') this.openDrawer(false);
                } catch (e) {
                    this.showToast('{{ __('messages.common.error') }}');
                }
                this.processing = false;
            },

            async openDrawer(manual) {
                try {
                    const res = await fetch(cfg.drawerUrl, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (data.ok) { if (manual) this.showToast('{{ __('messages.pos.drawer_opened') }}'); }
                    else if (manual) this.showToast('{{ __('messages.pos.drawer_failed') }}');
                } catch (e) { if (manual) this.showToast('{{ __('messages.pos.drawer_failed') }}'); }
            },

            printReceipt() {
                if (!this.lastSale) return;
                const w = window.open(this.lastSale.receipt_url, 'receipt', 'width=380,height=640');
                if (w) w.focus();
            },

            newSale() {
                this.lastSale = null; this.clearCart();
                this.customerId = ''; this.paymentMethod = 'cash';
                this.query = ''; this.results = [];
                this.$nextTick(() => this.$refs.scan?.focus());
            },

            fmt(n) { return cfg.currency + ' ' + window.bnDigits((Number(n)||0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})); },
            showToast(msg) { this.toast = msg; clearTimeout(this._toastTimer); this._toastTimer = setTimeout(() => this.toast = '', 2500); },
        };
    }
</script>
@endpush
