<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * BC-02: dat chi tieu thang cho cua hang (chi cap tren that su, khong phai chinh quan ly cua hang
 * do), chia cho nhan vien trong cua hang, va doc % dat qua BaoCaoBanHang.
 *
 * `workAt()` doi "doi tuong dang lam viec" toan cuc (dung cho hasRole/activeUnit cua spatie
 * permission), nen moi test chi goi workAt() ngay truoc khi dung chinh nguoi do, khong set truoc
 * nhieu nguoi roi dung sau — nguoi set sau se de lai boi canh cho nguoi goi truoc do.
 */
class ChiTieuThangTest extends TestCase
{
    use RefreshDatabase;

    private const THANG = '2026-12-01 00:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->travelTo('2026-12-23 05:00:00');
    }

    /** Lay nguoi va dat lam viec tai $tai (doi boi canh quyen toan cuc, dung ngay sau khi goi). */
    private function nguoi(string $email, string $tai): User
    {
        return User::query()->where('email', $email)->firstOrFail()->workAt($this->unit($tai));
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }

    private function thang(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::THANG, 'Asia/Ho_Chi_Minh');
    }

    public function test_cap_tren_dat_duoc_chi_tieu_cho_cua_hang_trong_chuoi(): void
    {
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('ql.chuoia@example.com', 'A'), $this->unit('A01'), $this->thang(), 800_000_000);
        $this->assertSame(800_000_000, BaoCaoBanHang::chiTieuCuaHang($this->unit('A01'), $this->thang()));

        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('ql.mienbac@example.com', 'A-MB'), $this->unit('A02'), $this->thang(), 500_000_000);
        $this->assertSame(500_000_000, BaoCaoBanHang::chiTieuCuaHang($this->unit('A02'), $this->thang()));
    }

    public function test_chu_luon_dat_duoc(): void
    {
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $this->unit('A01'), $this->thang(), 1);
        $this->assertSame(1, BaoCaoBanHang::chiTieuCuaHang($this->unit('A01'), $this->thang()));
    }

    public function test_quan_ly_chinh_cua_hang_khong_tu_dat_duoc(): void
    {
        $this->expectException(AuthorizationException::class);
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('ql.a01@example.com', 'A01'), $this->unit('A01'), $this->thang(), 1);
    }

    public function test_khong_dat_duoc_cho_cua_hang_thuoc_chuoi_khac(): void
    {
        $this->expectException(AuthorizationException::class);
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('ql.chuoib@example.com', 'B'), $this->unit('A01'), $this->thang(), 1);
    }

    public function test_dat_chi_tieu_bi_tu_choi_neu_thieu_quyen_du_dung_pham_vi(): void
    {
        // Ke toan tong lam viec o DN (cap tren that su cua moi cua hang) nhung vai tro Ke toan
        // khong co quyen Dat:ChiTieuThang: phai bi tu choi du pham vi hop le.
        $ketoan = $this->nguoi('ketoan@example.com', 'DN');

        $this->expectException(AuthorizationException::class);
        BaoCaoBanHang::datChiTieuCuaHang($ketoan, $this->unit('A01'), $this->thang(), 1);
    }

    public function test_chia_chi_tieu_bi_tu_choi_neu_thieu_quyen_du_dung_pham_vi(): void
    {
        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');

        $this->expectException(AuthorizationException::class);
        BaoCaoBanHang::chiaChiTieuChoNhanVien($thuNgan, $this->unit('A01'), $thuNgan, $this->thang(), 1);
    }

    public function test_dat_lai_ghi_de_khong_tao_dong_moi(): void
    {
        $capChuoi = $this->nguoi('ql.chuoia@example.com', 'A');
        BaoCaoBanHang::datChiTieuCuaHang($capChuoi, $this->unit('A01'), $this->thang(), 800_000_000);
        BaoCaoBanHang::datChiTieuCuaHang($capChuoi, $this->unit('A01'), $this->thang(), 900_000_000);

        $this->assertSame(1, DB::table('chi_tieu_thang')->where('don_vi_id', $this->unit('A01')->id)->whereNull('nhan_vien_id')->count());
        $this->assertSame(900_000_000, BaoCaoBanHang::chiTieuCuaHang($this->unit('A01'), $this->thang()));
    }

    public function test_quan_ly_chia_chi_tieu_cho_nhan_vien_trong_cua_hang(): void
    {
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');

        BaoCaoBanHang::chiaChiTieuChoNhanVien($quanLyA01, $this->unit('A01'), $thuNgan, $this->thang(), 150_000_000);
        $this->assertSame(150_000_000, BaoCaoBanHang::chiTieuCuaNguoi($thuNgan, $this->thang()));
    }

    public function test_quan_ly_chia_chi_tieu_cho_chinh_minh(): void
    {
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');

        BaoCaoBanHang::chiaChiTieuChoNhanVien($quanLyA01, $this->unit('A01'), $quanLyA01, $this->thang(), 50_000_000);
        $this->assertSame(50_000_000, BaoCaoBanHang::chiTieuCuaNguoi($quanLyA01, $this->thang()));
    }

    public function test_khong_chia_duoc_cho_nhan_vien_ngoai_pham_vi(): void
    {
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        // Nguoi chi lam o A11 (chuoi A, nhung ngoai pham vi quan ly A01).
        $khacCuaHang = User::factory()->create();
        $khacCuaHang->assignments()->create(['org_unit_id' => $this->unit('A11')->id, 'role_id' => Role::query()->where('name', 'Thu ngân')->sole()->id]);

        $this->expectException(AuthorizationException::class);
        BaoCaoBanHang::chiaChiTieuChoNhanVien($quanLyA01, $this->unit('A01'), $khacCuaHang, $this->thang(), 1);
    }

    public function test_khong_chia_duoc_cho_cua_hang_ngoai_pham_vi(): void
    {
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        $nguoiA11 = User::factory()->create();
        $nguoiA11->assignments()->create(['org_unit_id' => $this->unit('A11')->id, 'role_id' => Role::query()->where('name', 'Thu ngân')->sole()->id]);

        $this->expectException(AuthorizationException::class);
        BaoCaoBanHang::chiaChiTieuChoNhanVien($quanLyA01, $this->unit('A11'), $nguoiA11, $this->thang(), 1);
    }

    public function test_tong_phan_chia_vuot_chi_tieu_cua_hang_van_luu_duoc(): void
    {
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $this->unit('A01'), $this->thang(), 100_000_000);

        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        BaoCaoBanHang::chiaChiTieuChoNhanVien($quanLyA01, $this->unit('A01'), $this->nguoi('thungan.a01@example.com', 'A01'), $this->thang(), 80_000_000);
        BaoCaoBanHang::chiaChiTieuChoNhanVien($quanLyA01, $this->unit('A01'), $this->nguoi('thukho.a01@example.com', 'A01'), $this->thang(), 80_000_000);

        $this->assertSame(160_000_000, (int) DB::table('chi_tieu_thang')->where('don_vi_id', $this->unit('A01')->id)->whereNotNull('nhan_vien_id')->sum('so_tien'));
    }

    public function test_phan_tram_dat_cua_hang(): void
    {
        $this->donQuay($this->unit('A01'), 400_000_000);
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $this->unit('A01'), $this->thang(), 800_000_000);

        $doanhThu = BaoCaoBanHang::doanhThuCuaHangThang($this->unit('A01'), $this->thang());
        $chiTieu = BaoCaoBanHang::chiTieuCuaHang($this->unit('A01'), $this->thang());
        $this->assertSame(400_000_000, $doanhThu);
        $this->assertSame(50.0, BaoCaoBanHang::phanTramDat($doanhThu, $chiTieu));
    }

    public function test_chua_dat_chi_tieu_khong_chia_cho_0(): void
    {
        $this->assertNull(BaoCaoBanHang::chiTieuCuaHang($this->unit('A01'), $this->thang()));
        $this->assertNull(BaoCaoBanHang::phanTramDat(400_000_000, null));
    }

    public function test_chi_tieu_bang_0_khong_chia_cho_0(): void
    {
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $this->unit('A01'), $this->thang(), 0);
        $this->assertSame(0, BaoCaoBanHang::chiTieuCuaHang($this->unit('A01'), $this->thang()));
        $this->assertNull(BaoCaoBanHang::phanTramDat(400_000_000, 0));
    }

    public function test_nhan_vien_doi_cua_hang_giua_thang_cong_don_ca_hai_noi(): void
    {
        $nhanVien = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        // Gia su nhan vien cung co phan cong tam o A02 (chuyen giua thang) de chia duoc chi tieu o do.
        $nhanVien->assignments()->create(['org_unit_id' => $this->unit('A02')->id, 'role_id' => Role::query()->where('name', 'Thu ngân')->sole()->id]);

        BaoCaoBanHang::chiaChiTieuChoNhanVien($this->nguoi('ql.a01@example.com', 'A01'), $this->unit('A01'), $nhanVien, $this->thang(), 100_000_000);
        BaoCaoBanHang::chiaChiTieuChoNhanVien($this->nguoi('ql.chuoia@example.com', 'A'), $this->unit('A02'), $nhanVien, $this->thang(), 50_000_000);

        $this->donQuay($this->unit('A01'), 60_000_000, $nhanVien);
        $this->donQuay($this->unit('A02'), 30_000_000, $nhanVien);

        $tongChiTieu = BaoCaoBanHang::chiTieuCuaNguoi($nhanVien, $this->thang());
        $tongDoanhSo = BaoCaoBanHang::doanhSoCaNhanThang($nhanVien, $this->thang());
        $this->assertSame(150_000_000, $tongChiTieu);
        $this->assertSame(90_000_000, $tongDoanhSo);
        $this->assertSame(60.0, BaoCaoBanHang::phanTramDat($tongDoanhSo, $tongChiTieu));

        // Moi cua hang van giu doanh thu quay rieng cua minh.
        $this->assertSame(60_000_000, BaoCaoBanHang::doanhThuCuaHangThang($this->unit('A01'), $this->thang()));
        $this->assertSame(30_000_000, BaoCaoBanHang::doanhThuCuaHangThang($this->unit('A02'), $this->thang()));
    }

    public function test_chua_duoc_chia_chi_tieu_khong_chia_cho_0(): void
    {
        $this->assertNull(BaoCaoBanHang::chiTieuCuaNguoi(User::query()->where('email', 'thungan.a01@example.com')->firstOrFail(), $this->thang()));
    }

    public function test_phan_tram_cua_hang_gom_ca_don_truc_tuyen_va_tru_don_tra(): void
    {
        $this->donQuay($this->unit('A01'), 400_000_000);
        $this->donQuay($this->unit('A01'), 100_000_000, null, 'truc_tuyen');
        $goc = $this->donQuay($this->unit('A01'), 50_000_000, null, 'truc_tuyen');
        DB::table('don_hang')->insert([
            'kenh' => 'truc_tuyen', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->unit('A01')->id,
            'don_goc_id' => $goc, 'tien_hang' => -50_000_000, 'tong_tien' => -50_000_000,
            'hoan_thanh_luc' => '2026-12-11 03:00:00',
        ]);

        $this->assertSame(500_000_000, BaoCaoBanHang::doanhThuCuaHangThang($this->unit('A01'), $this->thang()));
    }

    private function donQuay(OrgUnit $donVi, int $tongTien, ?User $nguoiBan = null, string $kenh = 'tai_quay'): int
    {
        return (int) DB::table('don_hang')->insertGetId([
            'kenh' => $kenh, 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $donVi->id,
            'nguoi_ban_id' => $nguoiBan?->id, 'tien_hang' => $tongTien, 'tong_tien' => $tongTien,
            'hoan_thanh_luc' => '2026-12-10 03:00:00',
        ]);
    }
}
