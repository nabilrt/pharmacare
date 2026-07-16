<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SettingSeeder::class,
        ]);

        // Import the medicines dataset if not already present.
        if (Medicine::count() === 0) {
            $this->command->info('Importing medicines dataset...');
            Artisan::call('pharmacy:import-medicines', [], $this->command->getOutput());
        }

        $this->call([
            DemoDataSeeder::class,
        ]);
    }
}
