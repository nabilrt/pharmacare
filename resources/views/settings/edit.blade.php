@extends('layouts.app')
@section('title', __('messages.settings.title'))
@section('heading', __('messages.settings.title'))

@section('content')
@php $s = fn($k, $d='') => $settings[$k] ?? $d; @endphp
<div class="max-w-4xl mx-auto space-y-5" x-data="{ tab: 'general', drawer: {{ $s('cash_drawer_enabled') === '1' ? 'true' : 'false' }} }">
    <x-page-header :title="__('messages.settings.title')" :subtitle="__('messages.settings.subtitle')" />

    <div class="flex items-center gap-1.5 flex-wrap">
        @foreach (['general' => 'settings.pharmacy_profile', 'invoice' => 'settings.invoice', 'hardware' => 'settings.hardware', 'backup' => 'settings.backup'] as $t => $labelKey)
            <button type="button" @click="tab = '{{ $t }}'"
                    :class="tab === '{{ $t }}' ? 'bg-brand-500 text-white' : 'bg-cream-100 text-brand-700 hover:bg-cream-200'"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition">{{ __('messages.'.$labelKey) }}</button>
        @endforeach
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="card p-6 space-y-5" x-show="tab !== 'backup'">
        @csrf @method('PUT')

        {{-- GENERAL --}}
        <div x-show="tab === 'general'" class="space-y-5">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">{{ __('messages.settings.pharmacy_name') }} <span class="text-clay-500">*</span></label>
                    <input name="pharmacy_name" value="{{ $s('pharmacy_name') }}" class="field" required>
                </div>
                <div>
                    <label class="label">{{ __('messages.settings.pharmacy_name_bn') }}</label>
                    <input name="pharmacy_name_bn" value="{{ $s('pharmacy_name_bn') }}" class="field" style="font-family:'Hind Siliguri',sans-serif">
                </div>
            </div>
            <div>
                <label class="label">{{ __('messages.settings.tagline') }}</label>
                <input name="pharmacy_tagline" value="{{ $s('pharmacy_tagline') }}" class="field">
            </div>
            <div>
                <label class="label">{{ __('messages.common.address') }}</label>
                <input name="pharmacy_address" value="{{ $s('pharmacy_address') }}" class="field">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">{{ __('messages.common.phone') }}</label>
                    <input name="pharmacy_phone" value="{{ $s('pharmacy_phone') }}" class="field font-numeric">
                </div>
                <div>
                    <label class="label">{{ __('messages.common.email') }}</label>
                    <input name="pharmacy_email" type="email" value="{{ $s('pharmacy_email') }}" class="field">
                </div>
            </div>
        </div>

        {{-- INVOICE --}}
        <div x-show="tab === 'invoice'" x-cloak class="space-y-5">
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="label">{{ __('messages.settings.currency_symbol') }} <span class="text-clay-500">*</span></label>
                    <input name="currency_symbol" value="{{ $s('currency_symbol', '৳') }}" class="field" required>
                </div>
                <div>
                    <label class="label">{{ __('messages.settings.invoice_prefix') }}</label>
                    <input name="invoice_prefix" value="{{ $s('invoice_prefix', 'INV-') }}" class="field font-numeric">
                </div>
                <div>
                    <label class="label">{{ __('messages.settings.vat_percent') }}</label>
                    <input name="vat_percent" type="number" step="0.01" min="0" max="100" value="{{ $s('vat_percent', '0') }}" class="field font-numeric">
                </div>
            </div>
            <input type="hidden" name="purchase_prefix" value="{{ $s('purchase_prefix', 'PUR-') }}">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">{{ __('messages.settings.low_stock_threshold') }}</label>
                    <input name="low_stock_threshold" type="number" min="0" value="{{ $s('low_stock_threshold', '10') }}" class="field font-numeric">
                </div>
                <div>
                    <label class="label">{{ __('messages.settings.expiry_alert_days') }}</label>
                    <input name="expiry_alert_days" type="number" min="1" value="{{ $s('expiry_alert_days', '90') }}" class="field font-numeric">
                </div>
            </div>
            <div>
                <label class="label">{{ __('messages.settings.invoice_footer') }} (EN)</label>
                <input name="invoice_footer" value="{{ $s('invoice_footer') }}" class="field">
            </div>
            <div>
                <label class="label">{{ __('messages.settings.invoice_footer') }} (বাংলা)</label>
                <input name="invoice_footer_bn" value="{{ $s('invoice_footer_bn') }}" class="field" style="font-family:'Hind Siliguri',sans-serif">
            </div>
        </div>

        {{-- HARDWARE --}}
        <div x-show="tab === 'hardware'" x-cloak class="space-y-5">
            <p class="text-sm text-brand-500/70">
                {{ is_bangla()
                    ? 'এই ডিভাইসগুলো ঐচ্ছিক। বন্ধ থাকলে বিক্রয় কেন্দ্রে শুধু নাম দিয়ে ঔষধ খুঁজে বিক্রয় করা যাবে — কোনো হার্ডওয়্যার লাগবে না।'
                    : 'These devices are optional. With them off, the POS works purely by name search and no hardware is required.' }}
            </p>

            <label class="flex items-start gap-3 p-4 rounded-xl bg-cream-50 border border-cream-200 cursor-pointer">
                <input type="checkbox" name="barcode_enabled" value="1" @checked($s('barcode_enabled')==='1') class="mt-0.5 rounded border-cream-400 text-brand-500 focus:ring-brand-400 w-5 h-5">
                <span>
                    <span class="block font-semibold text-brand-800">{{ __('messages.settings.barcode_enabled') }}</span>
                    <span class="block text-sm text-brand-500/70">{{ __('messages.settings.barcode_help') }}</span>
                </span>
            </label>

            <label class="flex items-start gap-3 p-4 rounded-xl bg-cream-50 border border-cream-200 cursor-pointer">
                <input type="checkbox" name="cash_drawer_enabled" value="1" x-model="drawer" @checked($s('cash_drawer_enabled')==='1') class="mt-0.5 rounded border-cream-400 text-brand-500 focus:ring-brand-400 w-5 h-5">
                <span>
                    <span class="block font-semibold text-brand-800">{{ __('messages.settings.cash_drawer_enabled') }}</span>
                    <span class="block text-sm text-brand-500/70">{{ __('messages.settings.drawer_help') }}</span>
                </span>
            </label>

            <div class="grid sm:grid-cols-2 gap-4" x-show="drawer" x-cloak>
                <div>
                    <label class="label">{{ __('messages.settings.drawer_printer_ip') }}</label>
                    <input name="drawer_printer_ip" value="{{ $s('drawer_printer_ip') }}" class="field font-numeric" placeholder="192.168.0.100">
                </div>
                <div>
                    <label class="label">{{ __('messages.settings.drawer_printer_port') }}</label>
                    <input name="drawer_printer_port" type="number" value="{{ $s('drawer_printer_port', '9100') }}" class="field font-numeric">
                </div>
            </div>
            <p class="text-xs text-brand-500/60 flex items-start gap-2" x-show="drawer" x-cloak>
                <x-icon name="alert" class="w-4 h-4 shrink-0 mt-0.5" />
                {{ is_bangla()
                    ? 'নেটওয়ার্ক রসিদ প্রিন্টার সংযুক্ত থাকলে ও ড্রয়ার এর RJ11 পোর্টে যুক্ত থাকলে এই সেটিং কাজ করবে। আইপি খালি থাকলে ব্রাউজারের প্রিন্ট ডায়ালগ ব্যবহার হবে।'
                    : 'Works when a network receipt printer (with the drawer wired to its RJ11 port) is reachable. If the IP is blank, the browser print dialog is used to kick the drawer via the driver.' }}
            </p>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-cream-200">
            <button class="btn btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('messages.common.save') }}</button>
        </div>
    </form>

    {{-- BACKUP & RESTORE --}}
    <div x-show="tab === 'backup'" x-cloak class="space-y-5">
        <div class="card p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="grid place-items-center w-11 h-11 rounded-xl bg-brand-100 text-brand-600 shrink-0"><x-icon name="layers" class="w-5 h-5" /></div>
                    <div>
                        <h3 class="font-display text-lg text-brand-900">{{ __('messages.settings.backup_db') }}</h3>
                        <p class="text-sm text-brand-500/70 max-w-lg">{{ __('messages.settings.backup_desc') }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('backups.store') }}" x-data="{ loading: false }" @submit="loading = true">
                    @csrf
                    <button class="btn btn-primary" :disabled="loading">
                        <span x-show="!loading"><x-icon name="download" class="w-4 h-4" /> {{ __('messages.settings.create_backup') }}</span>
                        <span x-show="loading" x-cloak>{{ __('messages.common.loading') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="card overflow-hidden">
            <h3 class="font-display text-lg text-brand-900 p-5 pb-3">{{ __('messages.settings.backups_list') }}</h3>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr>
                        <th>{{ __('messages.common.name') }}</th>
                        <th class="text-right">{{ __('messages.settings.backup_size') }}</th>
                        <th class="hidden sm:table-cell">{{ __('messages.common.created_at') }}</th>
                        <th class="text-right">{{ __('messages.common.actions') }}</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($backups as $backup)
                            <tr>
                                <td class="font-numeric font-medium text-brand-800">{{ $backup['name'] }}</td>
                                <td class="text-right font-numeric">{{ number_format($backup['size'] / 1024, 1) }} KB</td>
                                <td class="hidden sm:table-cell font-numeric text-sm text-brand-500/70">{{ $backup['created']->format('d M Y, g:i A') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('backups.download', $backup['name']) }}" class="grid place-items-center w-8 h-8 rounded-lg text-brand-600 hover:bg-cream-100" title="{{ __('messages.common.export') }}"><x-icon name="download" class="w-4 h-4" /></a>
                                        <form method="POST" action="{{ route('backups.restore') }}" onsubmit="return confirm('{{ __('messages.settings.restore_confirm') }}')">
                                            @csrf
                                            <input type="hidden" name="filename" value="{{ $backup['name'] }}">
                                            <button class="grid place-items-center w-8 h-8 rounded-lg text-amber-accent hover:bg-cream-100" title="{{ __('messages.settings.restore') }}"><x-icon name="clock" class="w-4 h-4" /></button>
                                        </form>
                                        <form method="POST" action="{{ route('backups.destroy', $backup['name']) }}" onsubmit="return confirm('{{ __('messages.common.confirm_delete') }}')">
                                            @csrf @method('DELETE')
                                            <button class="grid place-items-center w-8 h-8 rounded-lg text-clay-500 hover:bg-clay-500/10" title="{{ __('messages.common.delete') }}"><x-icon name="trash" class="w-4 h-4" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state icon="layers" :title="__('messages.settings.no_backups')" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-brand-500/60 px-5 py-3 border-t border-cream-200 flex items-center gap-2">
                <x-icon name="alert" class="w-4 h-4 shrink-0" /> {{ __('messages.settings.restore_warning') }}
            </p>
        </div>
    </div>
</div>
@endsection
