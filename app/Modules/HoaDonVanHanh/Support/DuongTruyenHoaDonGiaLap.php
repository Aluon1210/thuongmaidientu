<?php

namespace App\Modules\HoaDonVanHanh\Support;

use RuntimeException;

/**
 * Ban gia lap cho phat trien va kiem thu (HD-01 buoc 1): khong goi mang that, nho ket qua trong
 * mot doi tuong (gan bang singleton). Tu choi chay o production de khong lam may chu that tuong
 * da phat hanh.
 */
final class DuongTruyenHoaDonGiaLap implements DuongTruyenHoaDon
{
    /** @var array<string, KetQuaHoaDon> maDon => hoa don dang co hieu luc cho don do */
    private array $hieuLuc = [];

    /** @var array<string, KetQuaHoaDon> soHoaDon => ket qua, de thayThe() tra cuu so goc */
    private array $theoSo = [];

    /** @var array<string, KetQuaHoaDon> "{soHoaDonGoc}::{maDon}" => ket qua, de thayThe() tu lap lai */
    private array $thayTheDaGui = [];

    /** @var array<string, string> */
    private array $loiMangSe = [];

    /** @var array<string, string> */
    private array $tuChoiSe = [];

    private int $dem = 0;

    public function __construct()
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Bản giả lập hóa đơn điện tử không được chạy ở production; cấu hình HOA_DON_DIEN_TU_DRIVER sang bản thật.');
        }
    }

    public function gui(YeuCauHoaDon $yeuCau): KetQuaHoaDon
    {
        if (isset($this->hieuLuc[$yeuCau->maDon])) {
            return $this->hieuLuc[$yeuCau->maDon];
        }

        $ketQua = $this->phatHanh($yeuCau->maDon);
        if ($ketQua->trangThai === TrangThaiHoaDon::ThanhCong) {
            $this->hieuLuc[$yeuCau->maDon] = $ketQua;
            $this->theoSo[(string) $ketQua->soHoaDon] = $ketQua;
        }

        return $ketQua;
    }

    public function tra(string $maDon): ?KetQuaHoaDon
    {
        return $this->hieuLuc[$maDon] ?? null;
    }

    public function thayThe(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon
    {
        if (! isset($this->theoSo[$soHoaDonGoc])) {
            return KetQuaHoaDon::biTuChoi("Hóa đơn gốc {$soHoaDonGoc} chưa từng được phát hành.");
        }

        $khoaLapLai = $soHoaDonGoc.'::'.$yeuCau->maDon;
        if (isset($this->thayTheDaGui[$khoaLapLai])) {
            return $this->thayTheDaGui[$khoaLapLai];
        }

        $ketQua = $this->phatHanh($yeuCau->maDon);
        if ($ketQua->trangThai === TrangThaiHoaDon::ThanhCong) {
            $this->thayTheDaGui[$khoaLapLai] = $ketQua;
            $this->theoSo[(string) $ketQua->soHoaDon] = $ketQua;
            $this->hieuLuc[$yeuCau->maDon] = $ketQua;
        }

        return $ketQua;
    }

    public function dieuChinh(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon
    {
        // Gia lap luu giong thay the: kiem so goc, lap lai duoc, tra() theo ma rieng cua lan dieu chinh.
        return $this->thayThe($soHoaDonGoc, $yeuCau);
    }

    /** Lan goi gui()/thayThe() ke tiep voi maDon nay se tra ve loi mang, khong luu nhu da phat hanh. */
    public function duaVaoLoiMang(string $maDon, string $thongBao = 'Không kết nối được bên truyền.'): void
    {
        $this->loiMangSe[$maDon] = $thongBao;
    }

    /** Lan goi gui()/thayThe() ke tiep voi maDon nay se bi ben truyen tu choi (vi du sai ma so thue). */
    public function duaVaoTuChoi(string $maDon, string $lyDo): void
    {
        $this->tuChoiSe[$maDon] = $lyDo;
    }

    private function phatHanh(string $maDon): KetQuaHoaDon
    {
        if (isset($this->loiMangSe[$maDon])) {
            $thongBao = $this->loiMangSe[$maDon];
            unset($this->loiMangSe[$maDon]);

            return KetQuaHoaDon::loiMang($thongBao);
        }

        if (isset($this->tuChoiSe[$maDon])) {
            $lyDo = $this->tuChoiSe[$maDon];
            unset($this->tuChoiSe[$maDon]);

            return KetQuaHoaDon::biTuChoi($lyDo);
        }

        $so = ++$this->dem;

        return KetQuaHoaDon::thanhCong(
            soHoaDon: sprintf('GL%06d', $so),
            maTraCuu: sprintf('TC%06d', $so),
            kyHieu: '1C26TGL',
        );
    }
}
