@extends('layouts.app')
@section('title', __('messages.purchases.add'))
@section('heading', __('messages.purchases.add'))

@section('content')
<div class="max-w-5xl mx-auto space-y-5" x-data="purchaseForm()">
    <a href="{{ route('purchases.index') }}" class="inline-flex items-center gap-1.5 text-sm text-brand-600 hover:text-brand-800">
        <x-icon name="chevron-left" class="w-4 h-4" /> {{ __('messages.common.back') }}
    </a>

    <form method="POST" action="{{ route('purchases.store') }}" @submit="if(!items.length){ $event.preventDefault(); alert('{{ __('messages.purchases.no_items') }}'); }">
        @csrf

        {{-- Header --}}
        <div class="card p-5 grid sm:grid-cols-3 gap-4">
            <div>
                <label class="label">{{ __('messages.purchases.invoice_no') }}</label>
                <input value="{{ $invoiceNo }}" class="field font-numeric bg-cream-50" readonly>
            </div>
            <div>
                <label class="label">{{ __('messages.purchases.supplier') }}</label>
                <select name="supplier_id" class="field">
                    <option value="">{{ __('messages.common.select') }}</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected(old('supplier_id')==$s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">{{ __('messages.purchases.purchase_date') }} <span class="text-clay-500">*</span></label>
                <input name="purchase_date" type="date" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" class="field font-numeric" required>
            </div>
        </div>

        {{-- Add item --}}
        <div class="card p-5 mt-5">
            <label class="label">{{ __('messages.purchases.add_item') }}</label>
            <div @medicine-selected="addItem($event.detail)">
                <x-medicine-picker name="_picker_ignore" :placeholder="__('messages.purchases.select_medicine')" />
            </div>

            {{-- Items --}}
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm" x-show="items.length" x-cloak>
                    <thead>
                        <tr class="text-left text-[11px] uppercase tracking-wide text-brand-500/60 border-b border-cream-200">
                            <th class="py-2 pr-2">{{ __('messages.nav.medicines') }}</th>
                            <th class="py-2 px-2 w-20">{{ __('messages.common.qty') }}</th>
                            <th class="py-2 px-2 w-28">{{ __('messages.inventory.purchase_price') }}</th>
                            <th class="py-2 px-2 w-28">{{ __('messages.inventory.sale_price') }}</th>
                            <th class="py-2 px-2 w-28">{{ __('messages.inventory.batch_no') }}</th>
                            <th class="py-2 px-2 w-36">{{ __('messages.inventory.expiry') }}</th>
                            <th class="py-2 pl-2 text-right w-24">{{ __('messages.common.total') }}</th>
                            <th class="w-8"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, i) in items" :key="item.uid">
                            <tr class="border-b border-cream-100">
                                <td class="py-2 pr-2">
                                    <div class="font-medium text-brand-800" x-text="item.name"></div>
                                    <div class="text-xs text-brand-500/70" x-text="item.generic || ''"></div>
                                    <input type="hidden" :name="`items[${i}][medicine_id]`" :value="item.id">
                                </td>
                                <td class="px-2"><input type="number" min="1" x-model.number="item.quantity" :name="`items[${i}][quantity]`" class="field font-numeric !py-1.5" required></td>
                                <td class="px-2"><input type="number" step="0.01" min="0" x-model.number="item.purchase_price" :name="`items[${i}][purchase_price]`" class="field font-numeric !py-1.5" required></td>
                                <td class="px-2"><input type="number" step="0.01" min="0" x-model.number="item.sale_price" :name="`items[${i}][sale_price]`" class="field font-numeric !py-1.5" required></td>
                                <td class="px-2"><input type="text" x-model="item.batch_no" :name="`items[${i}][batch_no]`" class="field font-numeric !py-1.5"></td>
                                <td class="px-2"><input type="date" x-model="item.expiry_date" :name="`items[${i}][expiry_date]`" class="field font-numeric !py-1.5"></td>
                                <td class="pl-2 text-right font-numeric font-semibold text-brand-800" x-text="fmt(item.quantity * item.purchase_price)"></td>
                                <td class="text-center"><button type="button" @click="removeItem(i)" class="text-clay-500 hover:text-clay-700"><x-icon name="trash" class="w-4 h-4" /></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <div x-show="!items.length" class="text-center py-8 text-brand-500/60 text-sm">{{ __('messages.purchases.no_items') }}</div>
            </div>
        </div>

        {{-- Totals --}}
        <div class="card p-5 mt-5 grid sm:grid-cols-2 gap-6">
            <div>
                <label class="label">{{ __('messages.common.note') }}</label>
                <textarea name="note" rows="3" class="field" placeholder="{{ __('messages.common.optional') }}">{{ old('note') }}</textarea>
            </div>
            <div class="space-y-2.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-brand-600">{{ __('messages.common.subtotal') }}</span>
                    <span class="font-numeric font-semibold" x-text="fmt(subtotal())"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-brand-600">{{ __('messages.common.discount') }}</span>
                    <div class="relative w-32">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-brand-400 text-xs">{{ currency_symbol() }}</span>
                        <input type="number" step="0.01" min="0" name="discount" x-model.number="discount" class="field font-numeric !py-1.5 pl-6 text-right">
                    </div>
                </div>
                <div class="flex items-center justify-between text-base pt-2 border-t border-cream-200">
                    <span class="font-semibold text-brand-800">{{ __('messages.common.grand_total') }}</span>
                    <span class="font-display text-xl text-brand-900 font-numeric" x-text="fmt(total())"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-brand-600">{{ __('messages.common.paid') }}</span>
                    <div class="relative w-32">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-brand-400 text-xs">{{ currency_symbol() }}</span>
                        <input type="number" step="0.01" min="0" name="paid" x-model.number="paid" class="field font-numeric !py-1.5 pl-6 text-right">
                    </div>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-brand-600">{{ __('messages.common.due') }}</span>
                    <span class="font-numeric font-semibold" :class="due() > 0 ? 'text-clay-600' : 'text-brand-800'" x-text="fmt(due())"></span>
                </div>
                <button class="btn btn-primary w-full mt-2" :disabled="!items.length"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function purchaseForm() {
        return {
            items: [],
            discount: 0,
            paid: 0,
            _uid: 1,
            addItem(m) {
                const existing = this.items.find(it => it.id === m.id);
                if (existing) { existing.quantity++; return; }
                this.items.push({
                    uid: this._uid++,
                    id: m.id, name: m.name, generic: m.generic,
                    quantity: 1,
                    purchase_price: +(m.unit_price * 0.8).toFixed(2),
                    sale_price: m.sale_price || m.unit_price,
                    batch_no: '', expiry_date: '',
                });
            },
            removeItem(i) { this.items.splice(i, 1); },
            subtotal() { return this.items.reduce((s, it) => s + (it.quantity * it.purchase_price), 0); },
            total() { return Math.max(0, this.subtotal() - (this.discount || 0)); },
            due() { return Math.max(0, this.total() - (this.paid || 0)); },
            fmt(n) { return '{{ currency_symbol() }} ' + window.bnDigits((Number(n) || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})); },
        };
    }
</script>
@endpush
