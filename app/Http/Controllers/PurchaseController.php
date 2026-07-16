<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Purchase;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $purchases = Purchase::query()
            ->with('supplier:id,name', 'user:id,name')
            ->when($request->filled('q'), fn ($q) => $q->where('invoice_no', 'like', '%'.$request->input('q').'%'))
            ->latest('purchase_date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('purchases.index', ['purchases' => $purchases, 'filters' => $request->only('q')]);
    }

    public function create()
    {
        return view('purchases.form', [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'invoiceNo' => $this->nextInvoiceNo(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'items.*.sale_price' => ['required', 'numeric', 'min:0'],
            'items.*.batch_no' => ['nullable', 'string', 'max:100'],
            'items.*.expiry_date' => ['nullable', 'date'],
        ]);

        if (empty($data['items'])) {
            throw ValidationException::withMessages(['items' => __('messages.purchases.no_items')]);
        }

        $purchase = DB::transaction(function () use ($data) {
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $subtotal += $item['quantity'] * $item['purchase_price'];
            }
            $discount = (float) ($data['discount'] ?? 0);
            $total = max(0, $subtotal - $discount);
            $paid = (float) ($data['paid'] ?? $total);
            $due = max(0, $total - $paid);

            $purchase = Purchase::create([
                'invoice_no' => $this->nextInvoiceNo(),
                'supplier_id' => $data['supplier_id'] ?? null,
                'user_id' => auth()->id(),
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => $paid,
                'due' => $due,
                'status' => 'received',
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $batch = StockBatch::create([
                    'medicine_id' => $item['medicine_id'],
                    'supplier_id' => $data['supplier_id'] ?? null,
                    'batch_no' => $item['batch_no'] ?? null,
                    'expiry_date' => $item['expiry_date'] ?? null,
                    'quantity' => $item['quantity'],
                    'initial_quantity' => $item['quantity'],
                    'purchase_price' => $item['purchase_price'],
                    'sale_price' => $item['sale_price'],
                    'reorder_level' => (int) setting('low_stock_threshold', 10),
                ]);

                $purchase->items()->create([
                    'medicine_id' => $item['medicine_id'],
                    'stock_batch_id' => $batch->id,
                    'batch_no' => $item['batch_no'] ?? null,
                    'expiry_date' => $item['expiry_date'] ?? null,
                    'quantity' => $item['quantity'],
                    'purchase_price' => $item['purchase_price'],
                    'sale_price' => $item['sale_price'],
                    'subtotal' => $item['quantity'] * $item['purchase_price'],
                ]);

                StockMovement::create([
                    'medicine_id' => $item['medicine_id'],
                    'stock_batch_id' => $batch->id,
                    'type' => 'purchase',
                    'quantity' => $item['quantity'],
                    'reference' => $purchase->invoice_no,
                    'user_id' => auth()->id(),
                ]);
            }

            if ($purchase->supplier_id && $due > 0) {
                Supplier::where('id', $purchase->supplier_id)->increment('due_balance', $due);
            }

            return $purchase;
        });

        ActivityLog::record('purchase', "Purchase {$purchase->invoice_no} recorded", $purchase);

        return redirect()->route('purchases.show', $purchase)->with('success', __('messages.purchases.created'));
    }

    public function show(Purchase $purchase)
    {
        $purchase->load('supplier', 'user', 'items.medicine:id,brand_name');

        return view('purchases.show', compact('purchase'));
    }

    public function destroy(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {
            // Roll back stock created by this purchase.
            foreach ($purchase->items as $item) {
                if ($item->stock_batch_id) {
                    StockBatch::where('id', $item->stock_batch_id)->delete();
                }
            }
            if ($purchase->supplier_id && $purchase->due > 0) {
                Supplier::where('id', $purchase->supplier_id)->decrement('due_balance', $purchase->due);
            }
            $purchase->delete();
        });

        ActivityLog::record('deleted', "Purchase {$purchase->invoice_no} deleted");

        return redirect()->route('purchases.index')->with('success', __('messages.purchases.deleted'));
    }

    private function nextInvoiceNo(): string
    {
        $prefix = setting('purchase_prefix', 'PUR-').now()->format('ym').'-';
        $last = Purchase::where('invoice_no', 'like', $prefix.'%')->max('invoice_no');
        $seq = $last ? ((int) substr($last, -5)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
