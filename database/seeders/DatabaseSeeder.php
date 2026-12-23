<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Cay to chuc, tai khoan va san pham mau chi tao tren may dev.
        if (app()->isLocal()) {
            $this->call([DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        }
    }
}
