<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private array $keys = [
        'pharmacy_name', 'pharmacy_name_bn', 'pharmacy_tagline', 'pharmacy_address',
        'pharmacy_phone', 'pharmacy_email', 'currency_symbol', 'invoice_prefix',
        'purchase_prefix', 'vat_percent', 'low_stock_threshold', 'expiry_alert_days',
        'invoice_footer', 'invoice_footer_bn',
        'barcode_enabled', 'cash_drawer_enabled', 'drawer_printer_ip', 'drawer_printer_port',
    ];

    public function edit(\App\Services\BackupService $backups)
    {
        return view('settings.edit', [
            'settings' => Setting::pluck('value', 'key')->toArray(),
            'backups' => $backups->list(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'pharmacy_name' => ['required', 'string', 'max:255'],
            'pharmacy_name_bn' => ['nullable', 'string', 'max:255'],
            'pharmacy_tagline' => ['nullable', 'string', 'max:255'],
            'pharmacy_address' => ['nullable', 'string', 'max:500'],
            'pharmacy_phone' => ['nullable', 'string', 'max:100'],
            'pharmacy_email' => ['nullable', 'email', 'max:255'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'purchase_prefix' => ['nullable', 'string', 'max:20'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'expiry_alert_days' => ['nullable', 'integer', 'min:1'],
            'invoice_footer' => ['nullable', 'string', 'max:255'],
            'invoice_footer_bn' => ['nullable', 'string', 'max:255'],
            'drawer_printer_ip' => ['nullable', 'string', 'max:64'],
            'drawer_printer_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        foreach ($this->keys as $key) {
            if (in_array($key, ['barcode_enabled', 'cash_drawer_enabled'], true)) {
                Setting::put($key, $request->boolean($key) ? '1' : '0');
            } elseif (array_key_exists($key, $data)) {
                Setting::put($key, (string) ($data[$key] ?? ''));
            }
        }

        ActivityLog::record('updated', 'Settings updated');

        return back()->with('success', __('messages.settings.saved'));
    }
}
