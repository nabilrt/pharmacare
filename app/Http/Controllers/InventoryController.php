<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Medicine;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $threshold = (int) setting('low_stock_threshold', 10);
        $expiryDays = (int) setting('expiry_alert_days', 90);

        $query = StockBatch::query()
            ->with(['medicine:id,brand_name,dosage_form', 'supplier:id,name']);

        if ($request->filled('q')) {
            $term = $request->input('q');
            $query->whereHas('medicine', fn ($m) => $m->where('brand_name', 'like', "%{$term}%"));
        }

        switch ($request->input('status')) {
            case 'low':
                $query->where('quantity', '>', 0)->where('quantity', '<=', $threshold);
                break;
            case 'out':
                $query->where('quantity', '<=', 0);
                break;
            case 'near':
                $query->where('quantity', '>', 0)
                    ->whereNotNull('expiry_date')
                    ->whereBetween('expiry_date', [now()->toDateString(), now()->addDays($expiryDays)->toDateString()]);
                break;
            case 'expired':
                $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<', now()->toDateString());
                break;
            default:
                $query->where('quantity', '>', 0);
        }

        $batches = $query->orderBy('expiry_date')->paginate(20)->withQueryString();

        // Summary tiles
        $totalUnits = (int) StockBatch::sum('quantity');
        $stockValue = (float) StockBatch::sum(DB::raw('quantity * purchase_price'));

        return view('inventory.index', [
            'batches' => $batches,
            'filters' => $request->only(['q', 'status']),
            'totalUnits' => $totalUnits,
            'stockValue' => $stockValue,
            'lowCount' => \App\Support\Alerts::lowStockCount(),
            'nearCount' => \App\Support\Alerts::expiringSoonCount(),
            'expiredCount' => \App\Support\Alerts::expiredCount(),
            'threshold' => $threshold,
        ]);
    }

    public function create(Request $request)
    {
        $medicine = $request->filled('medicine') ? Medicine::find($request->input('medicine')) : null;

        return view('inventory.form', [
            'batch' => new StockBatch(['reorder_level' => (int) setting('low_stock_threshold', 10), 'quantity' => 0]),
            'medicine' => $medicine,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $batch = DB::transaction(function () use ($data) {
            $batch = StockBatch::create([
                'medicine_id' => $data['medicine_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'batch_no' => $data['batch_no'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'quantity' => $data['quantity'],
                'initial_quantity' => $data['quantity'],
                'purchase_price' => $data['purchase_price'],
                'sale_price' => $data['sale_price'],
                'reorder_level' => $data['reorder_level'] ?? 10,
            ]);

            StockMovement::create([
                'medicine_id' => $batch->medicine_id,
                'stock_batch_id' => $batch->id,
                'type' => 'opening',
                'quantity' => $batch->quantity,
                'reference' => 'Opening stock',
                'user_id' => auth()->id(),
            ]);

            return $batch;
        });

        ActivityLog::record('created', "Stock added for medicine #{$batch->medicine_id} (+{$batch->quantity})", $batch);

        return redirect()->route('inventory.index')->with('success', __('messages.inventory.saved'));
    }

    public function edit(StockBatch $batch)
    {
        $batch->load('medicine:id,brand_name');

        return view('inventory.form', [
            'batch' => $batch,
            'medicine' => $batch->medicine,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, StockBatch $batch)
    {
        $data = $this->validateData($request, $batch);
        $delta = $data['quantity'] - $batch->quantity;

        DB::transaction(function () use ($batch, $data, $delta) {
            $batch->update([
                'supplier_id' => $data['supplier_id'] ?? null,
                'batch_no' => $data['batch_no'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'quantity' => $data['quantity'],
                'purchase_price' => $data['purchase_price'],
                'sale_price' => $data['sale_price'],
                'reorder_level' => $data['reorder_level'] ?? 10,
            ]);

            if ($delta !== 0) {
                StockMovement::create([
                    'medicine_id' => $batch->medicine_id,
                    'stock_batch_id' => $batch->id,
                    'type' => 'adjustment',
                    'quantity' => $delta,
                    'reference' => 'Manual adjustment',
                    'user_id' => auth()->id(),
                ]);
            }
        });

        ActivityLog::record('updated', "Stock batch #{$batch->id} adjusted", $batch);

        return redirect()->route('inventory.index')->with('success', __('messages.inventory.saved'));
    }

    public function destroy(StockBatch $batch)
    {
        $batch->delete();
        ActivityLog::record('deleted', "Stock batch #{$batch->id} deleted");

        return redirect()->route('inventory.index')->with('success', __('messages.common.deleted'));
    }

    private function validateData(Request $request, ?StockBatch $batch = null): array
    {
        return $request->validate([
            'medicine_id' => ['required', 'exists:medicines,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'batch_no' => ['nullable', 'string', 'max:100'],
            'expiry_date' => ['nullable', 'date'],
            'quantity' => ['required', 'integer', 'min:0'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
