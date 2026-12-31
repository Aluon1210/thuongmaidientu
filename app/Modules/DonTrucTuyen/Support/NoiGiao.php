<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Modules\Nen\Support\TienIch;

/**
 * Phuong khach chon lam noi giao, luu trong phien (WEB-08), moi nuoc mot khoa (doi nuoc khong mang phuong sang nuoc kia).
 * Chi luu ma phuong, khong luu vi tri that cua khach.
 *
 * @phpstan-type Phuong array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float}
 */
final class NoiGiao
{
    /** Khoa phien cua nuoc dang chon; Viet Nam giu khoa cu. */
    public static function khoa(): string
    {
        return NuocWeb::ma() === NuocWeb::GOC ? 'phuong_giao' : 'phuong_giao_'.NuocWeb::ma();
    }

    /** @return Phuong|null null khi khach chua chon */
    public static function daChon(): ?array
    {
        return TinhPhuong::tim((int) session(self::khoa()));
    }

    /**
     * Noi de xep hang khi khach chua chon (gio hang dien san va hoi lai, WEB-14): phuong mac dinh cua nuoc
     * (Viet Nam: Cau Giay, Ha Noi), khong khai thi phuong dau tien trong danh sach.
     *
     * @return Phuong
     */
    public static function lay(): array
    {
        $macDinh = TinhPhuong::cauHinh()['mac_dinh'] ?? array_key_first(TinhPhuong::phuong((int) array_key_first(TinhPhuong::tinh())));

        return self::daChon() ?? TinhPhuong::tim((int) $macDinh) ?? throw new \LogicException('Thieu noi giao mac dinh cua nuoc '.NuocWeb::ma().'.');
    }

    /**
     * Noi giao cua gio hang: khach chua dong vao o chon thi lay phuong dang xem.
     * Da dong vao ma chua xong (doi tinh, chua chon phuong) thi null, de don khong di nham noi.
     *
     * @return Phuong|null
     */
    public static function choGio(): ?array
    {
        return session()->exists(self::khoa()) ? self::daChon() : self::lay();
    }

    /** Ma la hoac 0 thi thanh chua chon. */
    public static function chon(int $maPhuong): void
    {
        session([self::khoa() => TinhPhuong::tim($maPhuong)['ma'] ?? null]);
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
