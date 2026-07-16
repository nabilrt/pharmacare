<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $sales = Sale::query()
            ->with('customer:id,name', 'user:id,name')
            ->when($request->filled('q'), fn ($q) => $q->where('invoice_no', 'like', '%'.$request->input('q').'%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('sale_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('sale_date', '<=', $request->input('to')))
            ->latest('sale_date')->latest('id')
            ->paginate(20)->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'filters' => $request->only(['q', 'from', 'to']),
            'totalRevenue' => (float) (clone $sales)->getCollection()->sum('total'),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'payment_method' => ['required', 'in:cash,card,mobile,due'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $sale = DB::transaction(function () use ($data, $stock) {
                $invoiceNo = $this->nextInvoiceNo();
                $subtotal = 0;
                $costTotal = 0;
                $lines = [];

                foreach ($data['items'] as $item) {
                    $medicine = Medicine::find($item['medicine_id']);
                    $qty = (int) $item['quantity'];
                    $price = (float) $item['price'];

                    $result = $stock->deductFefo($medicine->id, $qty, $invoiceNo, auth()->id());

                    $lineTotal = $qty * $price;
                    $subtotal += $lineTotal;
                    $costTotal += $result['cost'];

                    $lines[] = [
                        'medicine_id' => $medicine->id,
                        'stock_batch_id' => $result['batch_id'],
                        'medicine_name' => $medicine->brand_name,
                        'quantity' => $qty,
                        'price' => $price,
                        'cost_price' => $qty > 0 ? round($result['cost'] / $qty, 2) : 0,
                        'discount' => 0,
                        'subtotal' => $lineTotal,
                    ];
                }

                $discount = (float) ($data['discount'] ?? 0);
                $vatPercent = (float) setting('vat_percent', 0);
                $taxable = max(0, $subtotal - $discount);
                $tax = round($taxable * $vatPercent / 100, 2);
                $total = $taxable + $tax;

                $paymentMethod = $data['payment_method'];
                // Full payment for cash/card/mobile; partial allowed for "due".
                $paid = $paymentMethod === 'due'
                    ? min((float) ($data['paid'] ?? 0), $total)
                    : $total;
                $due = max(0, $total - $paid);

                $sale = Sale::create([
                    'invoice_no' => $invoiceNo,
                    'customer_id' => $data['customer_id'] ?? null,
                    'user_id' => auth()->id(),
                    'sale_date' => now(),
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'tax' => $tax,
                    'total' => $total,
                    'cost_total' => $costTotal,
                    'paid' => $paid,
                    'due' => $due,
                    'payment_method' => $paymentMethod,
                    'note' => $data['note'] ?? null,
                ]);

                foreach ($lines as $line) {
                    $sale->items()->create($line);
                }

                if ($sale->customer_id && $due > 0) {
                    Customer::where('id', $sale->customer_id)->increment('due_balance', $due);
                }

                return $sale;
            });
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['items' => __('messages.pos.insufficient_stock')]);
        }

        ActivityLog::record('sale', "Sale {$sale->invoice_no} — ".money($sale->total), $sale);

        // POS expects JSON; return invoice url for redirect/print.
        if ($request->wantsJson() || $request->boolean('ajax')) {
            return response()->json([
                'ok' => true,
                'sale_id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'receipt_url' => route('sales.receipt', $sale),
                'total' => (float) $sale->total,
            ]);
        }

        return redirect()->route('sales.show', $sale)->with('success', __('messages.pos.sale_complete'));
    }

    public function show(Sale $sale)
    {
        $sale->load('customer', 'user', 'items');

        return view('sales.show', compact('sale'));
    }

    public function receipt(Sale $sale)
    {
        $sale->load('customer', 'user', 'items');

        return view('sales.receipt', compact('sale'));
    }

    public function invoicePdf(Sale $sale, Request $request)
    {
        $sale->load('customer', 'user', 'items');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('sales.invoice-pdf', [
            'sale' => $sale,
            'currency' => setting('currency_symbol', '৳'),
        ])->setPaper('a4')->setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'Noto',
            'chroot' => [base_path(), storage_path()],
        ]);

        $filename = 'invoice-'.$sale->invoice_no.'.pdf';

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    public function destroy(Sale $sale, StockService $stock)
    {
        DB::transaction(function () use ($sale, $stock) {
            // Restore stock by reversing this sale's movements.
            $movements = StockMovement::where('reference', $sale->invoice_no)
                ->where('type', 'sale')->get();

            foreach ($movements as $m) {
                if ($m->stock_batch_id) {
                    \App\Models\StockBatch::where('id', $m->stock_batch_id)->increment('quantity', abs($m->quantity));
                    StockMovement::create([
                        'medicine_id' => $m->medicine_id,
                        'stock_batch_id' => $m->stock_batch_id,
                        'type' => 'return',
                        'quantity' => abs($m->quantity),
                        'reference' => $sale->invoice_no.' (void)',
                        'user_id' => auth()->id(),
                    ]);
                }
            }

            if ($sale->customer_id && $sale->due > 0) {
                Customer::where('id', $sale->customer_id)->decrement('due_balance', $sale->due);
            }

            $sale->delete();
        });

        ActivityLog::record('deleted', "Sale {$sale->invoice_no} voided");

        return redirect()->route('sales.index')->with('success', __('messages.sales.deleted'));
    }

    private function nextInvoiceNo(): string
    {
        $prefix = setting('invoice_prefix', 'INV-').now()->format('ym').'-';
        $last = Sale::where('invoice_no', 'like', $prefix.'%')->max('invoice_no');
        $seq = $last ? ((int) substr($last, -5)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
