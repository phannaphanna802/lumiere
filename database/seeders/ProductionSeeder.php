<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Everything the application needs to run, WITHOUT any demo data.
 * Create the first Super Admin afterwards with:  php artisan lumiere:admin
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
            PageSeeder::class,
        ]);
    }
}
