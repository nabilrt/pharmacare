<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockBatch;
use App\Support\Alerts;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        // KPIs
        $salesToday = Sale::whereDate('sale_date', $today)->count();
        $revenueToday = (float) Sale::whereDate('sale_date', $today)->sum('total');
        $revenueMonth = (float) Sale::where('sale_date', '>=', $monthStart)->sum('total');
        $profitMonth = (float) Sale::where('sale_date', '>=', $monthStart)
            ->select(DB::raw('SUM(total - cost_total - tax) as p'))->value('p');

        $totalMedicines = Medicine::count();
        $stockValue = (float) StockBatch::sum(DB::raw('quantity * purchase_price'));

        // 14-day sales trend
        $trend = Sale::where('sale_date', '>=', $today->copy()->subDays(13))
            ->select(DB::raw('DATE(sale_date) as d'), DB::raw('SUM(total) as total'))
            ->groupBy('d')->pluck('total', 'd')->toArray();

        $trendLabels = [];
        $trendValues = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $key = $date->toDateString();
            $trendLabels[] = $date->format('M j');
            $trendValues[] = round((float) ($trend[$key] ?? 0), 2);
        }

        // Top selling medicines (last 30 days)
        $topMedicines = SaleItem::whereHas('sale', fn ($q) => $q->where('sale_date', '>=', $today->copy()->subDays(30)))
            ->select('medicine_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(subtotal) as revenue'))
            ->groupBy('medicine_name')
            ->orderByDesc('qty')
            ->limit(6)
            ->get();

        $recentSales = Sale::with('customer')->latest('sale_date')->limit(7)->get();

        // Stock alerts
        $lowStockThreshold = (int) setting('low_stock_threshold', 10);
        $alertBatches = StockBatch::with('medicine:id,brand_name')
            ->where('quantity', '>', 0)
            ->where(function ($q) use ($lowStockThreshold) {
                $q->where('quantity', '<=', $lowStockThreshold)
                    ->orWhere(fn ($e) => $e->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '<=', now()->addDays((int) setting('expiry_alert_days', 90))));
            })
            ->orderBy('expiry_date')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'salesToday' => $salesToday,
            'revenueToday' => $revenueToday,
            'revenueMonth' => $revenueMonth,
            'profitMonth' => (float) $profitMonth,
            'totalMedicines' => $totalMedicines,
            'stockValue' => $stockValue,
            'lowStock' => Alerts::lowStockCount(),
            'expiringSoon' => Alerts::expiringSoonCount(),
            'expired' => Alerts::expiredCount(),
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'topMedicines' => $topMedicines,
            'recentSales' => $recentSales,
            'alertBatches' => $alertBatches,
        ]);
    }
}
