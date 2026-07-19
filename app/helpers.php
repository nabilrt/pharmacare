<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(): string
    {
        return Setting::get('currency_symbol', '৳');
    }
}

if (! function_exists('bn_digits')) {
    /** Convert Western digits 0-9 to Bengali ০-৯ when the locale is Bangla. */
    function bn_digits($value): string
    {
        $value = (string) $value;
        if (! is_bangla()) {
            return $value;
        }

        return strtr($value, [
            '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
            '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
        ]);
    }
}

if (! function_exists('bn_num')) {
    /** Number formatted with grouping, in Bengali numerals when locale is Bangla. */
    function bn_num($number, int $decimals = 0): string
    {
        return bn_digits(number_format((float) $number, $decimals));
    }
}

if (! function_exists('money')) {
    /** Format a number as currency, e.g. ৳ 1,250.00 (Bengali numerals in BN). */
    function money($amount, bool $withSymbol = true): string
    {
        $formatted = bn_digits(number_format((float) $amount, 2));

        return $withSymbol ? currency_symbol().' '.$formatted : $formatted;
    }
}

if (! function_exists('money_short')) {
    /** Compact currency for tiles, e.g. ৳ 12.5k, ৳ 1.2M (Bengali numerals in BN). */
    function money_short($amount): string
    {
        $amount = (float) $amount;
        $sym = currency_symbol().' ';
        if (abs($amount) >= 1_000_000) {
            return $sym.bn_digits(rtrim(rtrim(number_format($amount / 1_000_000, 2), '0'), '.')).'M';
        }
        if (abs($amount) >= 1_000) {
            return $sym.bn_digits(rtrim(rtrim(number_format($amount / 1_000, 1), '0'), '.')).'k';
        }

        return $sym.bn_digits(number_format($amount, 0));
    }
}

if (! function_exists('greeting_key')) {
    function greeting_key(): string
    {
        $h = (int) now()->format('H');

        return $h < 12 ? 'messages.dashboard.greeting_morning'
            : ($h < 17 ? 'messages.dashboard.greeting_afternoon' : 'messages.dashboard.greeting_evening');
    }
}

if (! function_exists('is_bangla')) {
    function is_bangla(): bool
    {
        return app()->getLocale() === 'bn';
    }
}

if (! function_exists('barcode_enabled')) {
    /** Barcode scanner hardware support — off unless the pharmacy turns it on. */
    function barcode_enabled(): bool
    {
        return setting('barcode_enabled') === '1';
    }
}

if (! function_exists('cash_drawer_enabled')) {
    /** Cash drawer hardware support — off unless the pharmacy turns it on. */
    function cash_drawer_enabled(): bool
    {
        return setting('cash_drawer_enabled') === '1';
    }
}
