<?php

namespace App\Support;

use App\Models\StockBatch;

class Alerts
{
    public static function lowStockCount(): int
    {
        $threshold = (int) setting('low_stock_threshold', 10);

        return StockBatch::where('quantity', '>', 0)
            ->where('quantity', '<=', $threshold)
            ->count();
    }

    public static function expiringSoonCount(): int
    {
        $days = (int) setting('expiry_alert_days', 90);

        return StockBatch::where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now()->toDateString(), now()->addDays($days)->toDateString()])
            ->count();
    }

    public static function expiredCount(): int
    {
        return StockBatch::where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->count();
    }

    /** Combined badge count. */
    public static function count(): int
    {
        return self::lowStockCount() + self::expiringSoonCount() + self::expiredCount();
    }
}
