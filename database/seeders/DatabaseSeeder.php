<?php

namespace Database\Seeders;

use App\Modules\Nen\Settings\BusinessSettings;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Tao du lieu mau cho ung dung.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        if (app()->isProduction()) {
            $this->call(CongTySeeder::class);
        }

        // Cay to chuc, tai khoan va san pham mau chi tao tren may dev.
        if (app()->isLocal()) {
            $this->call([DemoOrgSeeder::class, TaiKhoanDuAnSeeder::class, DemoSanPhamSeeder::class]);

            // May dev thu duoc dat hang ngay; may chu that de chu tu bat.
            app(BusinessSettings::class)->fill(['nhan_don_truc_tuyen' => true])->save();
        }
    }
}
