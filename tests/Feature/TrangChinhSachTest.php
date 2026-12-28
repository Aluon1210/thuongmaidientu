<?php

namespace Tests\Feature;

use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Support\BanNhapChinhSach;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lenh tao ban nhap cac trang chinh sach (the ND-04).
 */
class TrangChinhSachTest extends TestCase
{
    use RefreshDatabase;

    public function test_tao_sau_ban_nhap_chay_lai_khong_trung_va_khong_dang(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);

        $this->artisan('noi-dung:tao-trang-chinh-sach')->expectsOutputToContain('6 bản nháp')->assertExitCode(0);
        // Chu doi duong dan va xoa mot bai: chay lai van khong tao them.
        BaiViet::query()->where('duong_dan', 'lien-he')->firstOrFail()->update(['duong_dan' => 'lien-he-moi']);
        BaiViet::query()->where('duong_dan', 'doi-tra')->firstOrFail()->delete();
        $this->artisan('noi-dung:tao-trang-chinh-sach')->expectsOutputToContain('0 bản nháp')->assertExitCode(0);

        $this->assertSame(6, BaiViet::withTrashed()->count());
        $this->assertSame(6, BaiViet::withTrashed()->where(['loai' => 'trang', 'trang_thai' => 'ban_nhap'])->whereNull('dang_luc')->count());
        $this->assertStringContainsString('[ban_kinh_giao]', (string) BaiViet::query()->where('duong_dan', 'giao-hang')->value('noi_dung'));
        foreach (array_keys(BanNhapChinhSach::danhSach()) as $duongDan) {
            $this->get(route('trang', $duongDan))->assertNotFound();
        }
    }

    public function test_noi_dung_khong_bi_bo_loc_cat_mat(): void
    {
        foreach (BanNhapChinhSach::danhSach() as $bai) {
            $hien = (new BaiViet(['noi_dung' => $bai['noi_dung']]))->noiDungHien()->toHtml();
            $this->assertSame(trim(strip_tags($bai['noi_dung'])), trim(strip_tags(html_entity_decode($hien))));
        }
    }

    public function test_chua_co_chu_thi_bao_loi(): void
    {
        $this->artisan('noi-dung:tao-trang-chinh-sach')->assertExitCode(1);
        $this->assertSame(0, BaiViet::query()->count());
    }
}
