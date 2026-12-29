<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Orchestrates all development seeders in referential dependency order.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            CatalogSeeder::class,
            StoreOperationsSeeder::class,
        ]);
    }
}
