<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Seed core data along with sample customers, products, and transactions for local demo.
     */
    public function run(): void
    {
        $this->call([
            DatabaseSeeder::class,
            CustomerSeeder::class,
            ProductSeeder::class,
            TransactionSeeder::class,
        ]);
    }
}
