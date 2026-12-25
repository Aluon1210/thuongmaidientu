<?php

namespace App\Modules\HoaDonVanHanh\Support;

use RuntimeException;

/**
 * Ban gia lap cho phat trien va kiem thu (HD-01 buoc 1): khong goi mang that, nho ket qua trong
 * tien trinh theo maDon. Tu choi chay o production de khong lam may chu that tuong da phat hanh.
 */
final class DuongTruyenHoaDonGiaLap implements DuongTruyenHoaDon
{
    /** @var array<string, KetQuaHoaDon> */
    private static array $daGui = [];

    /** @var array<string, string> maDon => thong bao loi mang se nem ra o lan gui ke tiep */
    private static array $loiMangSe = [];

    /** @var array<string, string> maDon => ly do tu choi se tra ve o lan gui ke tiep */
    private static array $tuChoiSe = [];

    private static int $dem = 0;

    public function __construct()
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DuongTruyenHoaDonGiaLap khong duoc chay o production; cau hinh HOA_DON_DIEN_TU_DRIVER sang ban that.');
        }
    }

    public function gui(YeuCauHoaDon $yeuCau): KetQuaHoaDon
    {
        if (isset(self::$daGui[$yeuCau->maDon])) {
            return self::$daGui[$yeuCau->maDon];
        }

        $ketQua = $this->phatHanh($yeuCau->maDon);
        if ($ketQua->trangThai === TrangThaiHoaDon::ThanhCong) {
            self::$daGui[$yeuCau->maDon] = $ketQua;
        }

        return $ketQua;
    }

    public function tra(string $maDon): ?KetQuaHoaDon
    {
        return self::$daGui[$maDon] ?? null;
    }

    public function thaySo(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon
    {
        return $this->gui($yeuCau);
    }

    /** Lan goi gui() ke tiep voi maDon nay se tra ve loi mang, khong luu vao $daGui. */
    public static function duaVaoLoiMang(string $maDon, string $thongBao = 'Khong ket noi duoc ben truyen.'): void
    {
        self::$loiMangSe[$maDon] = $thongBao;
    }

    /** Lan goi gui() ke tiep voi maDon nay se bi ben truyen tu choi (vi du sai ma so thue). */
    public static function duaVaoTuChoi(string $maDon, string $lyDo): void
    {
        self::$tuChoiSe[$maDon] = $lyDo;
    }

    /** Xoa moi trang thai gia lap; goi giua cac bai kiem thu. */
    public static function datLai(): void
    {
        self::$daGui = [];
        self::$loiMangSe = [];
        self::$tuChoiSe = [];
        self::$dem = 0;
    }

    private function phatHanh(string $maDon): KetQuaHoaDon
    {
        if (isset(self::$loiMangSe[$maDon])) {
            $thongBao = self::$loiMangSe[$maDon];
            unset(self::$loiMangSe[$maDon]);

            return KetQuaHoaDon::loi($thongBao);
        }

        if (isset(self::$tuChoiSe[$maDon])) {
            $lyDo = self::$tuChoiSe[$maDon];
            unset(self::$tuChoiSe[$maDon]);

            return KetQuaHoaDon::loi($lyDo);
        }

        $so = ++self::$dem;

        return KetQuaHoaDon::thanhCong(
            soHoaDon: sprintf('GL%06d', $so),
            maTraCuu: sprintf('TC%06d', $so),
        );
    }
}
