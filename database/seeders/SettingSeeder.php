<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'pharmacy_name' => 'PharmaCare',
            'pharmacy_name_bn' => 'ফার্মাকেয়ার',
            'pharmacy_tagline' => 'Apothecary & Pharmacy Management',
            'pharmacy_address' => 'House 12, Road 5, Dhanmondi, Dhaka-1205, Bangladesh',
            'pharmacy_phone' => '+880 1700-000000',
            'pharmacy_email' => 'hello@pharmacare.test',
            'currency_symbol' => '৳',
            'currency_code' => 'BDT',
            'invoice_prefix' => 'INV-',
            'purchase_prefix' => 'PUR-',
            'vat_percent' => '0',
            'low_stock_threshold' => '10',
            'expiry_alert_days' => '90',
            'invoice_footer' => 'Thank you for your purchase. Get well soon!',
            'invoice_footer_bn' => 'কেনাকাটার জন্য ধন্যবাদ। সুস্থ থাকুন!',

            // Hardware / devices — off by default; most pharmacies run without them.
            'barcode_enabled' => '0',
            'cash_drawer_enabled' => '0',
            'drawer_printer_ip' => '',       // e.g. 192.168.0.100 (network receipt printer)
            'drawer_printer_port' => '9100',  // ESC/POS raw port
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
