<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::query()
            ->withCount('purchases')
            ->withSum('purchases as purchases_total', 'total')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $term = $request->input('q');
                $w->where('name', 'like', "%{$term}%")
                    ->orWhere('company', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', ['suppliers' => $suppliers, 'filters' => $request->only('q')]);
    }

    public function create()
    {
        return view('suppliers.form', ['supplier' => new Supplier()]);
    }

    public function store(Request $request)
    {
        $supplier = Supplier::create($this->validateData($request));
        ActivityLog::record('created', "Supplier “{$supplier->name}” added", $supplier);

        return redirect()->route('suppliers.index')->with('success', __('messages.common.created_msg'));
    }

    public function show(Supplier $supplier)
    {
        $supplier->loadCount('purchases');
        $purchases = $supplier->purchases()->latest('purchase_date')->limit(20)->get();

        return view('suppliers.show', compact('supplier', 'purchases'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validateData($request));
        ActivityLog::record('updated', "Supplier “{$supplier->name}” updated", $supplier);

        return redirect()->route('suppliers.index')->with('success', __('messages.common.updated_msg'));
    }

    public function destroy(Supplier $supplier)
    {
        $name = $supplier->name;
        $supplier->delete();
        ActivityLog::record('deleted', "Supplier “{$name}” deleted");

        return redirect()->route('suppliers.index')->with('success', __('messages.suppliers.deleted'));
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'opening_balance' => ['nullable', 'numeric'],
        ]);
    }
}
