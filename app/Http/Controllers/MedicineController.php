<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Generic;
use App\Models\Manufacturer;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        $query = Medicine::query()
            ->with(['generic:id,name', 'manufacturer:id,name'])
            ->withSum('batches as stock_qty', 'quantity')
            ->search($request->input('q'));

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('dosage_form')) {
            $query->where('dosage_form', $request->input('dosage_form'));
        }
        if ($request->filled('manufacturer')) {
            $query->where('manufacturer_id', $request->input('manufacturer'));
        }
        if ($request->input('stock') === 'in') {
            $query->having('stock_qty', '>', 0);
        }

        $sort = $request->input('sort', 'brand_name');
        $dir = $request->input('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $query->orderBy(in_array($sort, ['brand_name', 'unit_price', 'created_at']) ? $sort : 'brand_name', $dir);

        $medicines = $query->paginate(20)->withQueryString();

        return view('medicines.index', [
            'medicines' => $medicines,
            'dosageForms' => Medicine::query()->select('dosage_form')->whereNotNull('dosage_form')->distinct()->orderBy('dosage_form')->pluck('dosage_form'),
            'manufacturers' => Manufacturer::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['q', 'type', 'dosage_form', 'manufacturer', 'stock', 'sort', 'dir']),
        ]);
    }

    /** JSON search for pickers (inventory, purchases, POS). */
    public function search(Request $request)
    {
        $term = trim((string) $request->input('q'));
        $onlyStock = $request->boolean('in_stock');

        $query = Medicine::query()
            ->with(['generic:id,name'])
            ->withSum('batches as stock_qty', 'quantity')
            ->search($term)
            ->limit(20);

        // Direct barcode hit takes priority (only when the scanner is enabled).
        if (barcode_enabled() && $term !== '' && preg_match('/^\d{6,}$/', $term)) {
            $exact = (clone $query)->where('barcode', $term)->first();
            if ($exact) {
                return response()->json([$this->pickerRow($exact)]);
            }
        }

        if ($onlyStock) {
            $query->having('stock_qty', '>', 0);
        }

        $results = $query->orderBy('brand_name')->get()
            ->map(fn ($m) => $this->pickerRow($m));

        return response()->json($results);
    }

    /** Look up a single medicine by exact barcode (POS scanner). */
    public function barcode(Request $request)
    {
        if (! barcode_enabled()) {
            return response()->json(['found' => false, 'disabled' => true], 404);
        }

        $code = trim((string) $request->input('code'));
        $medicine = Medicine::with('generic:id,name')
            ->withSum('batches as stock_qty', 'quantity')
            ->where('barcode', $code)->first();

        if (! $medicine) {
            return response()->json(['found' => false], 404);
        }

        return response()->json(['found' => true, 'medicine' => $this->pickerRow($medicine)]);
    }

    private function pickerRow(Medicine $m): array
    {
        return [
            'id' => $m->id,
            'name' => $m->brand_name,
            'generic' => $m->generic->name ?? null,
            'strength' => $m->strength,
            'form' => $m->dosage_form,
            'barcode' => $m->barcode,
            'unit_price' => (float) $m->unit_price,
            'sale_price' => $m->defaultSalePrice(),
            'stock' => (int) ($m->stock_qty ?? 0),
        ];
    }

    public function show(Medicine $medicine)
    {
        $medicine->load(['generic', 'manufacturer', 'batches' => fn ($q) => $q->orderBy('expiry_date')]);

        return view('medicines.show', compact('medicine'));
    }

    public function create()
    {
        return view('medicines.form', [
            'medicine' => new Medicine(['type' => 'allopathic']),
            'manufacturers' => Manufacturer::orderBy('name')->pluck('name'),
            'generics' => Generic::orderBy('name')->limit(2000)->pluck('name'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $medicine = Medicine::create($this->prepare($data));

        ActivityLog::record('created', "Medicine “{$medicine->brand_name}” created", $medicine);

        return redirect()->route('medicines.show', $medicine)->with('success', __('messages.common.created_msg'));
    }

    public function edit(Medicine $medicine)
    {
        return view('medicines.form', [
            'medicine' => $medicine,
            'manufacturers' => Manufacturer::orderBy('name')->pluck('name'),
            'generics' => Generic::orderBy('name')->limit(2000)->pluck('name'),
        ]);
    }

    public function update(Request $request, Medicine $medicine)
    {
        $data = $this->validateData($request, $medicine);
        $medicine->update($this->prepare($data));

        ActivityLog::record('updated', "Medicine “{$medicine->brand_name}” updated", $medicine);

        return redirect()->route('medicines.show', $medicine)->with('success', __('messages.common.updated_msg'));
    }

    public function destroy(Medicine $medicine)
    {
        $name = $medicine->brand_name;
        $medicine->delete();

        ActivityLog::record('deleted', "Medicine “{$name}” deleted");

        return redirect()->route('medicines.index')->with('success', __('messages.medicines.deleted'));
    }

    private function validateData(Request $request, ?Medicine $medicine = null): array
    {
        return $request->validate([
            'brand_name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:allopathic,herbal'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'manufacturer_name' => ['nullable', 'string', 'max:255'],
            'dosage_form' => ['nullable', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:255'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'package_container' => ['nullable', 'string', 'max:500'],
            'package_size' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:64', 'unique:medicines,barcode'.($medicine ? ','.$medicine->id : '')],
        ]);
    }

    private function prepare(array $data): array
    {
        $genericId = null;
        if (! empty($data['generic_name'])) {
            $genericId = Generic::firstOrCreate(
                ['name' => $data['generic_name']],
                ['slug' => Str::slug($data['generic_name']).'-'.Str::random(4)]
            )->id;
        }

        $manufacturerId = null;
        if (! empty($data['manufacturer_name'])) {
            $manufacturerId = Manufacturer::firstOrCreate(
                ['name' => $data['manufacturer_name']],
                ['slug' => Str::slug($data['manufacturer_name']).'-'.Str::random(4)]
            )->id;
        }

        $payload = [
            'brand_name' => $data['brand_name'],
            'slug' => Str::slug($data['brand_name']),
            'type' => $data['type'],
            'generic_id' => $genericId,
            'manufacturer_id' => $manufacturerId,
            'dosage_form' => $data['dosage_form'] ?? null,
            'strength' => $data['strength'] ?? null,
            'unit_price' => $data['unit_price'],
            'package_container' => $data['package_container'] ?? null,
            'package_size' => $data['package_size'] ?? null,
        ];

        // The barcode field is hidden while the scanner is off — leave stored
        // codes untouched instead of blanking them on every save.
        if (barcode_enabled()) {
            $payload['barcode'] = $data['barcode'] ?? null;
        }

        return $payload;
    }
}
