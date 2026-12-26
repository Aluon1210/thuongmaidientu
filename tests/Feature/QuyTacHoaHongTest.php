<?php

namespace Tests\Feature;

use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\BaoCao\Models\QuyTacHoaHong;
use App\Modules\BaoCao\Support\KieuHoaHong;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * BC-07: dat va tra cuu muc hoa hong theo nhom hang hoac san pham, co hieu luc theo ngay, khong
 * doi so da tinh khi doi muc.
 *
 * workAt() doi "doi tuong dang lam viec" toan cuc (dung cho hasRole cua spatie permission), nen
 * chi goi workAt() ngay truoc khi dung chinh nguoi do (giong ChiTieuThangTest), khong goi truoc
 * cho nhieu nguoi trong setUp().
 */
class QuyTacHoaHongTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->travelTo('2026-01-01 05:00:00');
    }

    private function chu(): User
    {
        return User::query()->where('email', 'chu@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'DN')->sole());
    }

    private function khongPhaiChu(): User
    {
        return User::query()->where('email', 'ql.a01@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'A01')->sole());
    }

    public function test_chu_dat_duoc_quy_tac_cho_nhom_hang(): void
    {
        $nhom = NhomHang::query()->firstOrFail();

        $quyTac = QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2026-01-01'));

        $this->assertSame($nhom->id, $quyTac->nhom_hang_id);
        $this->assertNull($quyTac->san_pham_id);
    }

    public function test_nguoi_khong_phai_chu_goi_thang_bi_tu_choi(): void
    {
        $nhom = NhomHang::query()->firstOrFail();

        $this->expectException(AuthorizationException::class);

        QuyTacHoaHong::dat($this->khongPhaiChu(), $nhom, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2026-01-01'));
    }

    public function test_dat_ca_hai_doi_tuong_bi_tu_choi(): void
    {
        $nhom = NhomHang::query()->firstOrFail();
        $sanPham = SanPham::query()->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        QuyTacHoaHong::dat($this->chu(), $nhom, $sanPham, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2026-01-01'));
    }

    public function test_khong_dat_doi_tuong_nao_bi_tu_choi(): void
    {
        $this->expectException(InvalidArgumentException::class);

        QuyTacHoaHong::dat($this->chu(), null, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2026-01-01'));
    }

    public function test_phan_tram_qua_100_bi_tu_choi(): void
    {
        $nhom = NhomHang::query()->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::PhanTram, 10_001, CarbonImmutable::parse('2026-01-01'));
    }

    public function test_so_tien_am_bi_tu_choi(): void
    {
        $nhom = NhomHang::query()->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::SoTien, -1, CarbonImmutable::parse('2026-01-01'));
    }

    public function test_so_tien_vuot_tran_bi_tu_choi(): void
    {
        $nhom = NhomHang::query()->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::SoTien, 1_000_000_001, CarbonImmutable::parse('2026-01-01'));
    }

    public function test_ngay_ap_dung_da_qua_bi_tu_choi(): void
    {
        $nhom = NhomHang::query()->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2025-12-31'));
    }

    public function test_dat_lai_cung_doi_tuong_va_ngay_thi_sua_muc(): void
    {
        $nhom = NhomHang::query()->firstOrFail();
        $daDat = QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::PhanTram, 5_000, CarbonImmutable::parse('2026-01-01'));

        $daSua = QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::SoTien, 1_000, CarbonImmutable::parse('2026-01-01'));

        $this->assertSame($daDat->id, $daSua->id, 'Phai sua lai dong cu, khong tao dong moi.');
        $this->assertSame(1, QuyTacHoaHong::query()->count());
        $this->assertSame(KieuHoaHong::SoTien, $daSua->fresh()->kieu);
        $this->assertSame(1_000, $daSua->fresh()->muc);
    }

    public function test_san_pham_thang_nhom_hang(): void
    {
        $sanPham = SanPham::query()->whereNotNull('nhom_hang_id')->firstOrFail();
        QuyTacHoaHong::dat($this->chu(), $sanPham->nhomHang, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2026-01-01'));
        QuyTacHoaHong::dat($this->chu(), null, $sanPham, KieuHoaHong::SoTien, 20_000, CarbonImmutable::parse('2026-01-01'));

        $muc = QuyTacHoaHong::mucCho($sanPham, CarbonImmutable::parse('2026-06-01'));

        $this->assertSame(KieuHoaHong::SoTien, $muc->kieu);
        $this->assertSame(20_000, $muc->muc);
    }

    public function test_nhom_con_thang_nhom_cha(): void
    {
        $cha = NhomHang::query()->create(['ten' => 'Cha']);
        $con = NhomHang::query()->create(['ten' => 'Con', 'nhom_cha_id' => $cha->id]);
        $sanPham = SanPham::query()->create(['ten' => 'SP test', 'duong_dan' => 'sp-test-nhom-con', 'nhom_hang_id' => $con->id]);

        QuyTacHoaHong::dat($this->chu(), $cha, null, KieuHoaHong::PhanTram, 100, CarbonImmutable::parse('2026-01-01'));
        QuyTacHoaHong::dat($this->chu(), $con, null, KieuHoaHong::PhanTram, 300, CarbonImmutable::parse('2026-01-01'));

        $muc = QuyTacHoaHong::mucCho($sanPham, CarbonImmutable::parse('2026-06-01'));

        $this->assertSame(300, $muc->muc);
    }

    public function test_khong_co_quy_tac_nao_thi_muc_0(): void
    {
        $sanPham = SanPham::query()->whereNull('nhom_hang_id')->first()
            ?? SanPham::query()->create(['ten' => 'SP khong nhom', 'duong_dan' => 'sp-khong-nhom']);

        $muc = QuyTacHoaHong::mucCho($sanPham, CarbonImmutable::parse('2026-06-01'));

        $this->assertSame(0, $muc->muc);
    }

    public function test_doi_muc_khi_thang_dang_chay_khong_doi_so_da_tinh_truoc_do(): void
    {
        $nhom = NhomHang::query()->firstOrFail();
        $sanPham = SanPham::query()->create(['ten' => 'SP doi muc', 'duong_dan' => 'sp-doi-muc', 'nhom_hang_id' => $nhom->id]);

        QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2026-01-01'));
        $homNay = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::PhanTram, 1_000, $homNay->addDay());

        $mucHomNay = QuyTacHoaHong::mucCho($sanPham, $homNay);

        $this->assertSame(500, $mucHomNay->muc, 'Quy tac tuong lai chua co hieu luc hom nay.');
    }

    public function test_xoa_nhom_hang_trong_co_quy_tac_van_xoa_duoc(): void
    {
        $nhom = NhomHang::query()->create(['ten' => 'Nhom se xoa']);
        QuyTacHoaHong::dat($this->chu(), $nhom, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::parse('2026-01-01'));

        $this->assertTrue($nhom->delete());
        $this->assertSame(0, QuyTacHoaHong::query()->where('nhom_hang_id', $nhom->id)->count());
    }
}
