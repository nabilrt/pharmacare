<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (StockBatch::count() > 0) {
            $this->command->warn('Demo data already present — skipping.');

            return;
        }

        $suppliers = $this->seedSuppliers();
        $customers = $this->seedCustomers();
        $batches = $this->seedStock($suppliers);
        $this->seedSales($customers, $batches);
    }

    private function seedSuppliers(): array
    {
        $names = [
            ['Incepta Distribution', 'Incepta Pharmaceuticals Ltd.'],
            ['Square Wholesale', 'Square Pharmaceuticals Ltd.'],
            ['Beximco Depot', 'Beximco Pharmaceuticals Ltd.'],
            ['ACME Supplies', 'ACME Laboratories Ltd.'],
            ['Opsonin Traders', 'Opsonin Pharma Ltd.'],
            ['Renata Distributors', 'Renata Limited'],
            ['ACI Health', 'ACI Limited'],
            ['Eskayef Agency', 'Eskayef Pharmaceuticals Ltd.'],
        ];

        $ids = [];
        foreach ($names as $i => [$name, $company]) {
            $ids[] = Supplier::create([
                'name' => $name,
                'company' => $company,
                'phone' => '018'.str_pad((string) rand(10000000, 99999999), 8, '0'),
                'email' => strtolower(str_replace(' ', '.', $name)).'@supplier.test',
                'address' => 'Dhaka, Bangladesh',
                'opening_balance' => 0,
                'due_balance' => 0,
            ])->id;
        }

        return $ids;
    }

    private function seedCustomers(): array
    {
        $names = [
            'Walk-in Customer', 'Kamal Uddin', 'Nusrat Jahan', 'Abdur Rahim',
            'Sadia Islam', 'Tanvir Ahmed', 'Mitu Akter', 'Jahangir Alam',
            'Rupa Begum', 'Shahin Mia', 'Farhan Kabir', 'Lima Khatun',
        ];

        $ids = [];
        foreach ($names as $i => $name) {
            $ids[] = Customer::create([
                'name' => $name,
                'phone' => $i === 0 ? null : '017'.str_pad((string) rand(10000000, 99999999), 8, '0'),
                'address' => $i === 0 ? null : 'Dhaka',
                'due_balance' => 0,
            ])->id;
        }

        return $ids;
    }

    /** Give a random subset of medicines opening stock + barcodes. */
    private function seedStock(array $suppliers): array
    {
        $this->command->info('Seeding opening stock + barcodes...');
        $batchIds = [];
        $now = now();

        Medicine::query()
            ->inRandomOrder()
            ->limit(800)
            ->get(['id', 'unit_price', 'brand_id'])
            ->each(function (Medicine $med) use (&$batchIds, $suppliers, $now) {
                // Assign a scannable EAN-13 barcode.
                $med->barcode = $this->ean13('20'.str_pad((string) $med->id, 10, '0', STR_PAD_LEFT));
                $med->save();

                $unit = (float) $med->unit_price ?: rand(2, 50);
                // margin 12–30%
                $purchase = round($unit * (rand(70, 88) / 100), 2);
                $sale = $unit > 0 ? $unit : round($purchase * 1.2, 2);

                // expiry: mostly future, a few near-expiry / expired for alerts
                $roll = rand(1, 100);
                if ($roll <= 6) {
                    $expiry = $now->copy()->subDays(rand(5, 120));       // expired
                } elseif ($roll <= 20) {
                    $expiry = $now->copy()->addDays(rand(10, 85));        // near expiry
                } else {
                    $expiry = $now->copy()->addMonths(rand(6, 30));       // healthy
                }

                $qty = [0, 5, 8, 15, 30, 50, 80, 120][array_rand([0, 5, 8, 15, 30, 50, 80, 120])];
                $qty = max($qty, 5);

                $batch = StockBatch::create([
                    'medicine_id' => $med->id,
                    'supplier_id' => $suppliers[array_rand($suppliers)],
                    'batch_no' => 'B'.strtoupper(substr(md5((string) $med->id), 0, 6)),
                    'expiry_date' => $expiry->toDateString(),
                    'quantity' => $qty,
                    'initial_quantity' => $qty,
                    'purchase_price' => $purchase,
                    'sale_price' => $sale,
                    'reorder_level' => 10,
                ]);

                $batchIds[] = $batch->id;
            });

        return $batchIds;
    }

    /** Generate ~140 sample sales across the last 60 days. */
    private function seedSales(array $customers, array $batchIds): void
    {
        if (empty($batchIds)) {
            return;
        }

        $this->command->info('Seeding sample sales...');
        $cashier = User::where('role', 'cashier')->first() ?? User::first();
        $vat = (float) \App\Models\Setting::get('vat_percent', 0);

        $inStock = StockBatch::whereIn('id', $batchIds)
            ->where('quantity', '>', 0)
            ->with('medicine:id,brand_name')
            ->get()
            ->keyBy('id');

        $batchPool = $inStock->keys()->all();
        if (empty($batchPool)) {
            return;
        }

        $seq = 1;
        for ($d = 60; $d >= 0; $d--) {
            $day = Carbon::now()->subDays($d);
            $salesToday = rand(1, 4);

            for ($s = 0; $s < $salesToday; $s++) {
                DB::transaction(function () use (&$seq, $day, $customers, $inStock, $batchPool, $cashier, $vat) {
                    $lineCount = rand(1, 4);
                    $items = [];
                    $subtotal = 0;
                    $costTotal = 0;

                    for ($l = 0; $l < $lineCount; $l++) {
                        $bid = $batchPool[array_rand($batchPool)];
                        $batch = $inStock[$bid];
                        if ($batch->quantity <= 0) {
                            continue;
                        }
                        $qty = min($batch->quantity, rand(1, 3));
                        $price = (float) $batch->sale_price;
                        $cost = (float) $batch->purchase_price;
                        $lineTotal = $price * $qty;

                        $items[] = [
                            'medicine_id' => $batch->medicine_id,
                            'stock_batch_id' => $batch->id,
                            'medicine_name' => $batch->medicine->brand_name ?? 'Medicine',
                            'quantity' => $qty,
                            'price' => $price,
                            'cost_price' => $cost,
                            'discount' => 0,
                            'subtotal' => $lineTotal,
                        ];
                        $subtotal += $lineTotal;
                        $costTotal += $cost * $qty;
                        $batch->quantity -= $qty;
                        $batch->save();
                    }

                    if (empty($items)) {
                        return;
                    }

                    $discount = rand(0, 100) < 25 ? round($subtotal * 0.05, 2) : 0;
                    $taxable = $subtotal - $discount;
                    $tax = round($taxable * $vat / 100, 2);
                    $total = $taxable + $tax;

                    $saleDate = $day->copy()->setTime(rand(9, 21), rand(0, 59));

                    $sale = Sale::create([
                        'invoice_no' => 'INV-'.$saleDate->format('ym').'-'.str_pad((string) $seq++, 5, '0', STR_PAD_LEFT),
                        'customer_id' => $customers[array_rand($customers)],
                        'user_id' => $cashier?->id,
                        'sale_date' => $saleDate,
                        'subtotal' => $subtotal,
                        'discount' => $discount,
                        'tax' => $tax,
                        'total' => $total,
                        'cost_total' => $costTotal,
                        'paid' => $total,
                        'due' => 0,
                        'payment_method' => ['cash', 'cash', 'cash', 'card', 'mobile'][array_rand(['cash', 'cash', 'cash', 'card', 'mobile'])],
                    ]);

                    foreach ($items as $it) {
                        $sale->items()->create($it);
                    }
                });
            }
        }
    }

    /** Compute EAN-13 check digit and return the full 13-digit code. */
    private function ean13(string $twelve): string
    {
        $twelve = str_pad(substr($twelve, 0, 12), 12, '0', STR_PAD_LEFT);
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += ((int) $twelve[$i]) * ($i % 2 === 0 ? 1 : 3);
        }
        $check = (10 - ($sum % 10)) % 10;

        return $twelve.$check;
    }
}
