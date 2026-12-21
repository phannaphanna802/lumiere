<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate:fresh --seed
     *
     *  1. RolePermissionSeeder  REQUIRED - roles and permissions (config/permissions.php)
     *  2. SettingsSeeder        REQUIRED - default store settings (edit them in Admin > Settings)
     *  3. PageSeeder            REQUIRED - the CMS pages linked in the footer
     *  4. DemoDataSeeder        DEMO     - sample catalogue, accounts, orders and reviews
     *
     * For a real shop run only the first three:
     *   php artisan db:seed --class=ProductionSeeder
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
            PageSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
