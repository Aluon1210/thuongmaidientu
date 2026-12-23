<?php

namespace Tests\Feature;

use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\DuLieuSanPhamMau;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSanPhamSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_sample_products_once_with_reconciled_stock(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->seed(DemoSanPhamSeeder::class);

        $this->assertDatabaseCount('san_pham', count(DuLieuSanPhamMau::sanPham()));
        $this->assertGreaterThan(0, DB::table('ton_kho')->sum('so_luong'));
        $this->assertEquals(DB::table('ton_kho')->sum('so_luong'), DB::table('bien_dong_kho')->sum('so_luong'));
        $this->assertEquals(DB::table('ton_kho')->sum('so_luong'), DB::table('chi_tiet_phieu_kiem_ke')->sum('so_luong_dem'));
        $this->assertDatabaseHas('nhom_hang', ['duong_dan' => 'tap-hoa', 'ten' => 'Tạp hóa']);
        $this->assertDatabaseHas('nhom_hang', ['duong_dan' => 'nuoc-giai-khat']);
        $this->assertDatabaseHas('san_pham', ['duong_dan' => 'coca-cola-lon-320ml']);
        $this->assertDatabaseHas('san_pham', ['duong_dan' => 'iphone-17-256gb']);
    }
}
