<?php

namespace Tests\Unit;

use App\Modules\HoaDonVanHanh\Support\DongHoaDon;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDon;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDonGiaLap;
use App\Modules\HoaDonVanHanh\Support\NguoiMuaHoaDon;
use App\Modules\HoaDonVanHanh\Support\TrangThaiHoaDon;
use App\Modules\HoaDonVanHanh\Support\YeuCauHoaDon;
use RuntimeException;
use Tests\TestCase;

/**
 * HD-01 buoc 1: cua duy nhat DuongTruyenHoaDon va ban gia lap cho HD-02/HD-03 viet truoc khi co
 * hop dong voi ben truyen (QD-14).
 */
class DuongTruyenHoaDonGiaLapTest extends TestCase
{
    public function test_gui_thanh_cong_ra_so_hoa_don_va_ma_tra_cuu(): void
    {
        $ketQua = app(DuongTruyenHoaDon::class)->gui($this->yeuCau('DH000001'));

        $this->assertSame(TrangThaiHoaDon::ThanhCong, $ketQua->trangThai);
        $this->assertNotNull($ketQua->soHoaDon);
        $this->assertNotNull($ketQua->maTraCuu);
        $this->assertNull($ketQua->loi);
    }

    public function test_gui_lai_cung_ma_don_tra_dung_hoa_don_cu_khong_ra_so_moi(): void
    {
        $duongTruyen = app(DuongTruyenHoaDon::class);

        $lanDau = $duongTruyen->gui($this->yeuCau('DH000002'));
        $lanHai = $duongTruyen->gui($this->yeuCau('DH000002'));

        $this->assertSame($lanDau->soHoaDon, $lanHai->soHoaDon);
        $this->assertSame($lanDau->maTraCuu, $lanHai->maTraCuu);
    }

    public function test_tra_cuu_don_chua_gui_tra_ve_null(): void
    {
        $this->assertNull(app(DuongTruyenHoaDon::class)->tra('DH999999'));
    }

    public function test_tra_cuu_sau_khi_gui_ra_dung_hoa_don_da_phat_hanh(): void
    {
        $duongTruyen = app(DuongTruyenHoaDon::class);
        $daGui = $duongTruyen->gui($this->yeuCau('DH000003'));

        $tra = $duongTruyen->tra('DH000003');

        $this->assertSame($daGui->soHoaDon, $tra?->soHoaDon);
    }

    public function test_mo_phong_loi_mang(): void
    {
        /** @var DuongTruyenHoaDonGiaLap $duongTruyen */
        $duongTruyen = app(DuongTruyenHoaDon::class);
        $duongTruyen->duaVaoLoiMang('DH000004', 'Hết thời gian chờ.');

        $ketQua = $duongTruyen->gui($this->yeuCau('DH000004'));

        $this->assertSame(TrangThaiHoaDon::LoiMang, $ketQua->trangThai);
        $this->assertSame('Hết thời gian chờ.', $ketQua->loi);
        $this->assertNull($duongTruyen->tra('DH000004'), 'Gui loi khong duoc luu nhu da phat hanh.');
    }

    public function test_mo_phong_bi_tu_choi(): void
    {
        /** @var DuongTruyenHoaDonGiaLap $duongTruyen */
        $duongTruyen = app(DuongTruyenHoaDon::class);
        $duongTruyen->duaVaoTuChoi('DH000005', 'Sai mã số thuế.');

        $ketQua = $duongTruyen->gui($this->yeuCau('DH000005'));

        $this->assertSame(TrangThaiHoaDon::BiTuChoi, $ketQua->trangThai);
        $this->assertSame('Sai mã số thuế.', $ketQua->loi);
    }

    public function test_thay_the_tu_choi_khi_hoa_don_goc_khong_ton_tai(): void
    {
        $ketQua = app(DuongTruyenHoaDon::class)->thayThe('GL999999', $this->yeuCau('DH000006-TRA1'));

        $this->assertSame(TrangThaiHoaDon::BiTuChoi, $ketQua->trangThai);
        $this->assertNotNull($ketQua->loi);
    }

    public function test_thay_the_cung_ma_don_voi_don_goc_van_ra_so_moi(): void
    {
        // UC-902: huy don dung lai dung ma don cu khi phat hanh hoa don dieu chinh.
        $duongTruyen = app(DuongTruyenHoaDon::class);
        $goc = $duongTruyen->gui($this->yeuCau('DH000007'));

        $dieuChinh = $duongTruyen->thayThe((string) $goc->soHoaDon, $this->yeuCau('DH000007'));

        $this->assertSame(TrangThaiHoaDon::ThanhCong, $dieuChinh->trangThai);
        $this->assertNotSame($goc->soHoaDon, $dieuChinh->soHoaDon);
    }

    public function test_thay_the_goi_lai_cung_yeu_cau_tra_dung_hoa_don_thay_the_khong_ra_so_thu_ba(): void
    {
        $duongTruyen = app(DuongTruyenHoaDon::class);
        $goc = $duongTruyen->gui($this->yeuCau('DH000008'));

        $lanDau = $duongTruyen->thayThe((string) $goc->soHoaDon, $this->yeuCau('DH000008-TRA1'));
        $lanHai = $duongTruyen->thayThe((string) $goc->soHoaDon, $this->yeuCau('DH000008-TRA1'));

        $this->assertSame($lanDau->soHoaDon, $lanHai->soHoaDon);
    }

    public function test_sau_khi_thay_the_tra_cuu_tra_ve_hoa_don_dang_co_hieu_luc(): void
    {
        $duongTruyen = app(DuongTruyenHoaDon::class);
        $goc = $duongTruyen->gui($this->yeuCau('DH000009'));
        $dieuChinh = $duongTruyen->thayThe((string) $goc->soHoaDon, $this->yeuCau('DH000009'));

        $hienHanh = $duongTruyen->tra('DH000009');

        $this->assertSame($dieuChinh->soHoaDon, $hienHanh?->soHoaDon);
    }

    public function test_ban_gia_lap_tu_choi_chay_o_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);

        new DuongTruyenHoaDonGiaLap;
    }

    public function test_driver_khong_biet_bao_loi_ro(): void
    {
        config(['services.hoa_don_dien_tu.driver' => 'mot_ben_chua_viet']);
        $this->app->forgetInstance(DuongTruyenHoaDon::class);

        $this->expectException(RuntimeException::class);

        app(DuongTruyenHoaDon::class);
    }

    private function yeuCau(string $maDon): YeuCauHoaDon
    {
        return new YeuCauHoaDon(
            maDon: $maDon,
            nguoiMua: new NguoiMuaHoaDon(ten: 'Khách lẻ'),
            dong: [new DongHoaDon(tenHang: 'Ốp lưng', soLuong: 1, donGia: 100_000, thueSuat: '10')],
            tongTien: 100_000,
        );
    }
}
