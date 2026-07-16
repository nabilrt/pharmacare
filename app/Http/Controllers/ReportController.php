<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $base = Sale::whereBetween('sale_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $agg = (clone $base)->selectRaw('
            COUNT(*) as cnt,
            COALESCE(SUM(total),0) as revenue,
            COALESCE(SUM(cost_total),0) as cost,
            COALESCE(SUM(discount),0) as discount,
            COALESCE(SUM(tax),0) as tax,
            COALESCE(SUM(total - cost_total - tax),0) as profit
        ')->first();

        // Revenue over time — bucket by day for short ranges, by month for long ones.
        $spanDays = $from->diffInDays($to);
        $byMonth = $spanDays > 92;

        $dayLabels = [];
        $dayValues = [];

        if ($byMonth) {
            $data = (clone $base)->selectRaw("DATE_FORMAT(sale_date, '%Y-%m') as m, SUM(total) as total")
                ->groupBy('m')->pluck('total', 'm')->toArray();
            $cursor = $from->copy()->startOfMonth();
            while ($cursor <= $to) {
                $key = $cursor->format('Y-m');
                $dayLabels[] = $cursor->format('M Y');
                $dayValues[] = round((float) ($data[$key] ?? 0), 2);
                $cursor->addMonth();
            }
        } else {
            $data = (clone $base)->selectRaw('DATE(sale_date) as d, SUM(total) as total')
                ->groupBy('d')->pluck('total', 'd')->toArray();
            $cursor = $from->copy();
            while ($cursor <= $to) {
                $key = $cursor->toDateString();
                $dayLabels[] = $cursor->format('M j');
                $dayValues[] = round((float) ($data[$key] ?? 0), 2);
                $cursor->addDay();
            }
        }

        // By payment method
        $byPayment = (clone $base)->selectRaw('payment_method, SUM(total) as total')
            ->groupBy('payment_method')->pluck('total', 'payment_method')->toArray();

        // Top products in range
        $topProducts = SaleItem::whereHas('sale', fn ($q) => $q->whereBetween('sale_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]))
            ->selectRaw('medicine_name, SUM(quantity) as qty, SUM(subtotal) as revenue, SUM((price - cost_price) * quantity) as profit')
            ->groupBy('medicine_name')->orderByDesc('revenue')->limit(10)->get();

        return view('reports.index', [
            'from' => $from, 'to' => $to,
            'agg' => $agg,
            'dayLabels' => $dayLabels, 'dayValues' => $dayValues,
            'byPayment' => $byPayment,
            'topProducts' => $topProducts,
            'preset' => $request->input('preset', 'month'),
        ]);
    }

    public function stock()
    {
        $threshold = (int) setting('low_stock_threshold', 10);
        $expiryDays = (int) setting('expiry_alert_days', 90);

        $stockValue = (float) StockBatch::sum(DB::raw('quantity * purchase_price'));
        $retailValue = (float) StockBatch::sum(DB::raw('quantity * sale_price'));
        $totalUnits = (int) StockBatch::sum('quantity');

        $lowStock = StockBatch::with('medicine:id,brand_name')
            ->where('quantity', '>', 0)->where('quantity', '<=', $threshold)
            ->orderBy('quantity')->limit(50)->get();

        $expiring = StockBatch::with('medicine:id,brand_name')
            ->where('quantity', '>', 0)->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now()->toDateString(), now()->addDays($expiryDays)->toDateString()])
            ->orderBy('expiry_date')->limit(50)->get();

        $expired = StockBatch::with('medicine:id,brand_name')
            ->where('quantity', '>', 0)->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->orderBy('expiry_date')->limit(50)->get();

        // Stock value by manufacturer (top 8)
        $byManufacturer = DB::table('stock_batches')
            ->join('medicines', 'stock_batches.medicine_id', '=', 'medicines.id')
            ->leftJoin('manufacturers', 'medicines.manufacturer_id', '=', 'manufacturers.id')
            ->selectRaw('COALESCE(manufacturers.name, "—") as name, SUM(stock_batches.quantity * stock_batches.purchase_price) as value')
            ->groupBy('name')->orderByDesc('value')->limit(8)->get();

        return view('reports.stock', compact(
            'stockValue', 'retailValue', 'totalUnits',
            'lowStock', 'expiring', 'expired', 'byManufacturer', 'threshold'
        ));
    }

    public function exportSales(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $sales = Sale::with('customer:id,name', 'user:id,name')
            ->whereBetween('sale_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('sale_date')->get();

        $filename = 'sales-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice', 'Date', 'Customer', 'Cashier', 'Payment', 'Subtotal', 'Discount', 'Tax', 'Total', 'Cost', 'Profit', 'Paid', 'Due']);
            foreach ($sales as $s) {
                fputcsv($out, [
                    $s->invoice_no, $s->sale_date->format('Y-m-d H:i'),
                    $s->customer->name ?? 'Walk-in', $s->user->name ?? '',
                    $s->payment_method, $s->subtotal, $s->discount, $s->tax,
                    $s->total, $s->cost_total, $s->profit(), $s->paid, $s->due,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** Resolve a date range from preset or explicit from/to. */
    private function range(Request $request): array
    {
        if ($request->filled('from') && $request->filled('to')) {
            return [Carbon::parse($request->input('from')), Carbon::parse($request->input('to'))];
        }

        return match ($request->input('preset', 'month')) {
            'today' => [Carbon::today(), Carbon::today()],
            'week' => [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()],
            'year' => [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()],
            default => [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()],
        };
    }
}
