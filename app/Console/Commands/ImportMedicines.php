<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportMedicines extends Command
{
    protected $signature = 'pharmacy:import-medicines
                            {--file= : Path to CSV (defaults to database/data/medicine.csv)}
                            {--fresh : Truncate medicine/generic/manufacturer tables first}';

    protected $description = 'Import the Bangladeshi medicines dataset (HuggingFace Mahadih534/all-Bangladeshi-medicines) into the database';

    /** name => id */
    private array $manufacturers = [];
    private array $generics = [];
    /** slug => true (to guarantee uniqueness) */
    private array $manufacturerSlugs = [];
    private array $genericSlugs = [];

    public function handle(): int
    {
        $file = $this->option('file') ?: database_path('data/medicine.csv');

        if (! is_file($file)) {
            $this->error("CSV not found: {$file}");

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->warn('Truncating medicines, generics, manufacturers...');
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('medicines')->truncate();
            DB::table('generics')->truncate();
            DB::table('manufacturers')->truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        // Pre-load existing lookups so re-runs are idempotent.
        $this->manufacturers = DB::table('manufacturers')->pluck('id', 'name')->toArray();
        $this->generics = DB::table('generics')->pluck('id', 'name')->toArray();
        $this->manufacturerSlugs = array_fill_keys(DB::table('manufacturers')->pluck('slug')->toArray(), true);
        $this->genericSlugs = array_fill_keys(DB::table('generics')->pluck('slug')->toArray(), true);

        $handle = fopen($file, 'r');
        fgetcsv($handle); // skip header

        $now = now();
        $buffer = [];
        $count = 0;

        $this->output->write('Importing');

        while (($row = fgetcsv($handle)) !== false) {
            [$brandId, $brandName, $type, $slug, $dosageForm, $generic, $strength, $manufacturer, $packageContainer, $packageSize] = array_pad($row, 10, null);

            $brandName = trim((string) $brandName);
            if ($brandName === '') {
                continue;
            }

            $manufacturerId = $this->resolveManufacturer(trim((string) $manufacturer), $now);
            $genericId = $this->resolveGeneric(trim((string) $generic), $now);

            $buffer[] = [
                'brand_id' => is_numeric($brandId) ? (int) $brandId : null,
                'brand_name' => $brandName,
                'slug' => trim((string) $slug) ?: Str::slug($brandName),
                'type' => strtolower(trim((string) $type)) === 'herbal' ? 'herbal' : 'allopathic',
                'dosage_form' => trim((string) $dosageForm) ?: null,
                'generic_id' => $genericId,
                'manufacturer_id' => $manufacturerId,
                'strength' => trim((string) $strength) ?: null,
                'package_container' => mb_substr(trim((string) $packageContainer), 0, 500) ?: null,
                'package_size' => trim((string) $packageSize) ?: null,
                'unit_price' => $this->parsePrice((string) $packageContainer),
                'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ];

            $count++;

            if (count($buffer) >= 1000) {
                DB::table('medicines')->insert($buffer);
                $buffer = [];
                $this->output->write('.');
            }
        }

        if ($buffer) {
            DB::table('medicines')->insert($buffer);
        }
        fclose($handle);

        $this->newLine(2);
        $this->info("✔ Imported {$count} medicines");
        $this->info('  Manufacturers: '.count($this->manufacturers));
        $this->info('  Generics: '.count($this->generics));

        return self::SUCCESS;
    }

    private function resolveManufacturer(string $name, $now): ?int
    {
        if ($name === '') {
            return null;
        }
        if (! isset($this->manufacturers[$name])) {
            $slug = $this->uniqueSlug($name, $this->manufacturerSlugs);
            $this->manufacturers[$name] = DB::table('manufacturers')->insertGetId([
                'name' => $name, 'slug' => $slug, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        return $this->manufacturers[$name];
    }

    private function resolveGeneric(string $name, $now): ?int
    {
        if ($name === '') {
            return null;
        }
        if (! isset($this->generics[$name])) {
            $slug = $this->uniqueSlug($name, $this->genericSlugs);
            $this->generics[$name] = DB::table('generics')->insertGetId([
                'name' => $name, 'slug' => $slug, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        return $this->generics[$name];
    }

    /** Extract Taka price — prefer "Unit Price: ৳ X", else first "৳ X". */
    private function parsePrice(string $text): float
    {
        if (preg_match('/Unit Price:\s*৳\s*([0-9][0-9,]*\.?[0-9]*)/u', $text, $m)) {
            return (float) str_replace(',', '', $m[1]);
        }
        if (preg_match('/৳\s*([0-9][0-9,]*\.?[0-9]*)/u', $text, $m)) {
            return (float) str_replace(',', '', $m[1]);
        }

        return 0.0;
    }

    /** Generate a slug unique against the given used-set (mutates the set). */
    private function uniqueSlug(string $name, array &$used): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $i = 2;
        while (isset($used[$slug])) {
            $slug = $base.'-'.$i++;
        }
        $used[$slug] = true;

        return $slug;
    }
}
