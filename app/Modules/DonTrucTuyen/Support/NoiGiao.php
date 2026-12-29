<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Modules\Nen\Support\TienIch;

/**
 * Phuong khach chon lam noi giao, luu trong phien (WEB-08).
 * Chi luu ma phuong, khong luu vi tri that cua khach.
 *
 * @phpstan-type Phuong array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float}
 */
final class NoiGiao
{
    /** Phuong Cau Giay, Ha Noi: de xep hang khi khach chua chon; gio hang dien san va hoi lai (WEB-14). */
    private const MAC_DINH = 166;

    /** @return Phuong|null null khi khach chua chon */
    public static function daChon(): ?array
    {
        return TinhPhuong::tim((int) session('phuong_giao'));
    }

    /** @return Phuong */
    public static function lay(): array
    {
        return self::daChon() ?? TinhPhuong::tim(self::MAC_DINH) ?? throw new \LogicException('Thieu phuong mac dinh trong tinh-phuong.php.');
    }

    /**
     * Noi giao cua gio hang: khach chua dong vao o chon thi lay phuong dang xem.
     * Da dong vao ma chua xong (doi tinh, chua chon phuong) thi null, de don khong di nham noi.
     *
     * @return Phuong|null
     */
    public static function choGio(): ?array
    {
        return session()->exists('phuong_giao') ? self::daChon() : self::lay();
    }

    /** Ma la hoac 0 thi thanh chua chon. */
    public static function chon(int $maPhuong): void
    {
        session(['phuong_giao' => TinhPhuong::tim($maPhuong)['ma'] ?? null]);
    }

    /** Khach da chon noi ma moi cua hang deu o ngoai ban kinh giao. */
    public static function ngoaiVung(): bool
    {
        $noi = self::daChon();

        $banKinh = DanhMucWeb::banKinhGiao();

        return $noi !== null && array_all(
            DanhMucWeb::khung()['cuaHang'],
            fn (\stdClass $c): bool => (TienIch::kmGiua($noi['vi_do'], $noi['kinh_do'], $c) ?? INF) >= $banKinh,
        );
    }
}
