<?php

namespace Tests\Feature;

use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rang buoc o co so du lieu cua cac bang giai doan 2-5 (thay doi OpenSpec thiet-ke-co-so-du-lieu).
 * Chua co lop du lieu cho cac bang nay, nen ghi thang bang DB::table: kiem tra dung rang buoc cua bang,
 * khong phu thuoc nghiep vu.
 */
class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    // --- Danh muc san pham ---

    public function test_trung_ma_hang_bi_tu_choi(): void
    {
        $this->bienThe(['ma_hang' => 'AT-DO-M']);

        $this->assertBiTuChoi(fn () => $this->bienThe(['ma_hang' => 'AT-DO-M']));
    }

    public function test_trung_ma_vach_bi_tu_choi_nhung_nhieu_bien_the_chua_co_ma_vach_van_luu_duoc(): void
    {
        $this->bienThe(['ma_vach' => '8930000000017']);
        $this->assertBiTuChoi(fn () => $this->bienThe(['ma_vach' => '8930000000017']));

        $this->bienThe(['ma_vach' => null]);
        $this->bienThe(['ma_vach' => null]);
        $this->assertSame(2, DB::table('bien_the')->whereNull('ma_vach')->count());
    }

    public function test_trung_duong_dan_san_pham_bi_tu_choi(): void
    {
        $this->sanPham(['duong_dan' => 'ao-thun']);

        $this->assertBiTuChoi(fn () => $this->sanPham(['duong_dan' => 'ao-thun']));
    }

    public function test_khong_xoa_duoc_nhom_hang_con_san_pham_hoac_nhom_con(): void
    {
        $nhom = $this->nhomHang();
        $this->sanPham(['nhom_hang_id' => $nhom]);
        $this->assertBiTuChoi(fn () => DB::table('nhom_hang')->where('id', $nhom)->delete());

        $nhomCha = $this->nhomHang();
        $this->nhomHang(['nhom_cha_id' => $nhomCha]);
        $this->assertBiTuChoi(fn () => DB::table('nhom_hang')->where('id', $nhomCha)->delete());
    }

    public function test_san_pham_moi_mac_dinh_khong_bao_hanh_va_thue_suat_10(): void
    {
        $sanPham = DB::table('san_pham')->find($this->sanPham());

        $this->assertSame(0, (int) $sanPham->so_thang_bao_hanh);
        $this->assertSame('10', $sanPham->thue_suat);
        $this->assertTrue((bool) $sanPham->dang_hoat_dong);
    }

    // --- Kho ---

    public function test_trung_dong_ton_cung_don_vi_va_bien_the_bi_tu_choi(): void
    {
        $donVi = $this->donVi();
        $bienThe = $this->bienThe();
        $this->tonKho($donVi, $bienThe);

        $this->assertBiTuChoi(fn () => $this->tonKho($donVi, $bienThe));
    }

    public function test_trung_bien_the_trong_mot_phieu_kiem_ke_bi_tu_choi(): void
    {
        $bienThe = $this->bienThe();
        $phieu = DB::table('phieu_kiem_ke')->insertGetId([
            'don_vi_id' => $this->donVi(),
            'nguoi_tao_id' => $this->nguoiDung(),
        ]);
        $dong = ['phieu_kiem_ke_id' => $phieu, 'bien_the_id' => $bienThe, 'so_luong_he_thong' => 12, 'so_luong_dem' => 10];
        DB::table('chi_tiet_phieu_kiem_ke')->insert($dong);

        $this->assertBiTuChoi(fn () => DB::table('chi_tiet_phieu_kiem_ke')->insert($dong));
    }

    public function test_khong_xoa_duoc_bien_the_hoac_don_vi_da_co_dong_ton(): void
    {
        $donVi = $this->donVi();
        $bienThe = $this->bienThe();
        $this->tonKho($donVi, $bienThe);

        $this->assertBiTuChoi(fn () => DB::table('bien_the')->where('id', $bienThe)->delete());
        $this->assertBiTuChoi(fn () => DB::table('org_units')->where('id', $donVi)->delete());
    }

    public function test_khong_xoa_duoc_nha_cung_cap_da_co_phieu_nhap_hang(): void
    {
        $nhaCungCap = DB::table('nha_cung_cap')->insertGetId(['ten' => 'NCC Demo']);
        DB::table('phieu_nhap_hang')->insert([
            'don_vi_id' => $this->donVi(),
            'nha_cung_cap_id' => $nhaCungCap,
            'nguoi_tao_id' => $this->nguoiDung(),
        ]);

        $this->assertSame('ban_nhap', DB::table('phieu_nhap_hang')->value('trang_thai'));
        $this->assertBiTuChoi(fn () => DB::table('nha_cung_cap')->where('id', $nhaCungCap)->delete());
    }

    // --- Khach hang ---

    public function test_trung_so_dien_thoai_khach_bi_tu_choi(): void
    {
        $this->khachHang(['so_dien_thoai' => '0901234567']);

        $this->assertBiTuChoi(fn () => $this->khachHang(['so_dien_thoai' => '0901234567']));
    }

    public function test_xoa_tai_khoan_trang_web_thi_khach_van_con_va_mat_lien_ket(): void
    {
        $taiKhoan = $this->nguoiDung();
        $khach = $this->khachHang(['tai_khoan_id' => $taiKhoan]);
        $this->donHang(['khach_hang_id' => $khach]);

        DB::table('users')->where('id', $taiKhoan)->delete();

        $this->assertNull(DB::table('khach_hang')->where('id', $khach)->value('tai_khoan_id'));
        $this->assertSame(1, DB::table('don_hang')->where('khach_hang_id', $khach)->count());
    }

    // --- Ban hang ---

    public function test_trung_ma_giao_dich_thanh_toan_bi_tu_choi(): void
    {
        $donHang = $this->donHang();
        $thanhToan = ['don_hang_id' => $donHang, 'hinh_thuc' => 'chuyen_khoan', 'so_tien' => 500_000, 'ma_giao_dich' => 'FT2612220001'];
        DB::table('thanh_toan')->insert($thanhToan);

        $this->assertBiTuChoi(fn () => DB::table('thanh_toan')->insert($thanhToan));
    }

    public function test_khong_xoa_duoc_nguoi_ban_khach_hoac_bien_the_da_co_don(): void
    {
        $nguoiBan = $this->nguoiDung();
        $khach = $this->khachHang();
        $bienThe = $this->bienThe();
        $donHang = $this->donHang(['nguoi_ban_id' => $nguoiBan, 'khach_hang_id' => $khach]);
        $this->dongDon($donHang, $bienThe);

        $this->assertBiTuChoi(fn () => DB::table('users')->where('id', $nguoiBan)->delete());
        $this->assertBiTuChoi(fn () => DB::table('khach_hang')->where('id', $khach)->delete());
        $this->assertBiTuChoi(fn () => DB::table('bien_the')->where('id', $bienThe)->delete());
    }

    public function test_khong_xoa_duoc_cua_hang_da_co_ca(): void
    {
        $cuaHang = $this->donVi();
        DB::table('ca_lam')->insert([
            'don_vi_id' => $cuaHang,
            'thu_ngan_id' => $this->nguoiDung(),
            'tien_dau_ca' => 1_000_000,
            'mo_luc' => now(),
        ]);

        $this->assertBiTuChoi(fn () => DB::table('org_units')->where('id', $cuaHang)->delete());
    }

    public function test_hai_dong_don_cung_so_seri_van_luu_duoc_khi_may_tra_lai_roi_ban_lai(): void
    {
        $bienThe = $this->bienThe();
        $this->dongDon($this->donHang(), $bienThe, ['so_seri' => 'SN-0001']);
        $this->dongDon($this->donHang(), $bienThe, ['so_seri' => 'SN-0001']);

        $this->assertSame(2, DB::table('chi_tiet_don_hang')->where('so_seri', 'SN-0001')->count());
    }

    // --- Ham dung chung ---

    private function assertBiTuChoi(callable $thaoTac): void
    {
        try {
            $thaoTac();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Co so du lieu le ra phai tu choi thao tac nay.');
    }

    private function donVi(): int
    {
        return OrgUnit::factory()->create()->id;
    }

    private function nguoiDung(): int
    {
        return User::factory()->create()->id;
    }

    /** @param  array<string, mixed>  $cot */
    private function nhomHang(array $cot = []): int
    {
        return DB::table('nhom_hang')->insertGetId($cot + ['ten' => 'Nhóm '.fake()->unique()->word()]);
    }

    /** @param  array<string, mixed>  $cot */
    private function sanPham(array $cot = []): int
    {
        return DB::table('san_pham')->insertGetId($cot + [
            'ten' => 'Sản phẩm',
            'duong_dan' => fake()->unique()->slug(),
        ]);
    }

    /** @param  array<string, mixed>  $cot */
    private function bienThe(array $cot = []): int
    {
        return DB::table('bien_the')->insertGetId($cot + [
            'san_pham_id' => $this->sanPham(),
            'ma_hang' => fake()->unique()->bothify('MH-#####'),
            'gia_ban' => 150_000,
        ]);
    }

    private function tonKho(int $donVi, int $bienThe): int
    {
        return DB::table('ton_kho')->insertGetId(['don_vi_id' => $donVi, 'bien_the_id' => $bienThe]);
    }

    /** @param  array<string, mixed>  $cot */
    private function khachHang(array $cot = []): int
    {
        return DB::table('khach_hang')->insertGetId($cot + [
            'so_dien_thoai' => fake()->unique()->numerify('09########'),
            'ten' => 'Khách',
        ]);
    }

    /** @param  array<string, mixed>  $cot */
    private function donHang(array $cot = []): int
    {
        return DB::table('don_hang')->insertGetId($cot + [
            'kenh' => 'tai_quay',
            'trang_thai' => 'hoan_thanh',
            'don_vi_id' => $this->donVi(),
            'tien_hang' => 150_000,
            'tong_tien' => 150_000,
        ]);
    }

    /** @param  array<string, mixed>  $cot */
    private function dongDon(int $donHang, int $bienThe, array $cot = []): int
    {
        return DB::table('chi_tiet_don_hang')->insertGetId($cot + [
            'don_hang_id' => $donHang,
            'bien_the_id' => $bienThe,
            'ten_hang' => 'Tai nghe X',
            'so_luong' => 1,
            'don_gia' => 150_000,
            'gia_von' => 100_000,
            'thue_suat' => '10',
        ]);
    }
}
