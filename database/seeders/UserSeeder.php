<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin', 'email' => 'admin@pharmacare.test',
                'role' => 'admin', 'phone' => '01700000001', 'locale' => 'en',
            ],
            [
                'name' => 'Farhana Rahman', 'email' => 'pharmacist@pharmacare.test',
                'role' => 'pharmacist', 'phone' => '01700000002', 'locale' => 'bn',
            ],
            [
                'name' => 'Rakib Hasan', 'email' => 'cashier@pharmacare.test',
                'role' => 'cashier', 'phone' => '01700000003', 'locale' => 'en',
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                array_merge($u, [
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ])
            );
        }
    }
}
