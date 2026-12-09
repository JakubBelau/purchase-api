<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Intentionally public demo accounts; never seed these into production.
        User::firstOrCreate(['email' => 'admin@example.test'], [
            'name' => 'Demo Admin', 'password' => Hash::make('demo-password'), 'is_admin' => true,
        ]);
        User::firstOrCreate(['email' => 'buyer@example.test'], [
            'name' => 'Demo Buyer', 'password' => Hash::make('demo-password'),
        ]);
        foreach ([['Keyboard', 'KEY-01', 19900, 5], ['Mouse', 'MOUSE-01', 7900, 10]] as [$name, $sku, $price, $stock]) {
            Product::firstOrCreate(['sku' => $sku], ['name' => $name, 'price_cents' => $price, 'stock' => $stock]);
        }
    }
}
