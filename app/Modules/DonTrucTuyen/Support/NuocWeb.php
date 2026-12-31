<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Models\GiaBanTheoNuoc;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Support\TienIch;

/**
 * Nuoc khach dang chon tren trang ban hang (OpenSpec da-quoc-gia, quyet dinh 11). Luu o cookie quoc_gia.
 * Doc o day thay cho lop kiem tra yeu cau rieng: yeu cau Livewire cap nhat cung mang cookie, nen moi loi vao doc cung mot cho.
 */
final class NuocWeb
{
    public const COOKIE = 'quoc_gia';

    public const GOC = 'VN';

    /**
     * Nuoc chon duoc: co cua hang dang nhan don web va da co danh sach noi giao. Thu tu theo config/quoc-gia.php.
     *
     * @return array<string, string> ma nuoc => ten
     */
    public static function danhSach(): array
    {
        $coCuaHang = OrgUnit::query()->whereIn('id', OrgUnit::query()->nhanDonWeb()->select('quoc_gia_id'))->pluck('ma_quoc_gia')->all();
        $ds = [];
        foreach (config('quoc-gia') as $ma => $nuoc) {
            if (in_array($ma, $coCuaHang, true) && TinhPhuong::tinh($ma) !== []) {
                $ds[$ma] = $nuoc['ten'];
            }
        }

        return $ds;
    }

    /** Ma nuoc dang chon; chua chon, ma la hoac nuoc chua mo thi la Viet Nam. Tinh mot lan moi yeu cau. */
    public static function ma(): string
    {
        $yeuCau = request();
        if (! $yeuCau->attributes->has(self::COOKIE)) {
            $ma = $yeuCau->cookie(self::COOKIE);
            $yeuCau->attributes->set(self::COOKIE, is_string($ma) && $ma !== self::GOC && isset(self::danhSach()[$ma]) ? $ma : self::GOC);
        }

        return $yeuCau->attributes->get(self::COOKIE);
    }

    /** Id don vi quoc gia dang chon. */
    public static function id(): int
    {
        return GiaBanTheoNuoc::idNuoc(self::ma());
    }

    public static function ten(): string
    {
        return config('quoc-gia.'.self::ma().'.ten');
    }

    public static function tienTe(): string
    {
        return config('quoc-gia.'.self::ma().'.tien_te');
    }

    /** Ten don vi tien de ghi trong cau, vd "triệu đồng". */
    public static function tenTien(): string
    {
        return config('quoc-gia.'.self::ma().'.ten_tien');
    }

    public static function tien(int|string $so): string
    {
        return TienIch::tien($so, self::tienTe());
    }
}
