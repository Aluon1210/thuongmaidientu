<?php

namespace App\Modules\Nen\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Ham dung chung cho nhieu mo-dun: dinh dang tien/ngay/ma don, ten bien the, bo dau, khoang cach
 * duong chim bay. Chuyen tu DonCuaKhach va DanhMucWeb (the NM-09 dot 2), khong doi cach hien.
 */
class TienIch
{
    private const GIO = 'Asia/Ho_Chi_Minh';

    public static function ma(int $id): string
    {
        return 'DH'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function ngay(?string $luc): string
    {
        return $luc === null ? '' : Carbon::parse($luc, 'UTC')->setTimezone(self::GIO)->format('d/m/Y H:i');
    }

    /** So tien kem ky hieu, vi du "1.250.000 ₫". Noi goi lay tien te tu don vi cua chung tu (OrgUnit::tienTeCua). */
    public static function tien(int|string $so, string $tienTe = 'VND'): string
    {
        return number_format((int) $so, 0, ',', '.').' '.self::kyHieu($tienTe);
    }

    public static function kyHieu(string $tienTe = 'VND'): string
    {
        return array_column(config('quoc-gia'), 'ky_hieu', 'tien_te')[$tienTe] ?? $tienTe;
    }

    /** Ten hien thi cua mot bien the, vi du "iPhone 17 256GB - Đen": gia tri da co trong ten thi khong ghi lai. */
    public static function tenBienThe(\stdClass $bienThe): string
    {
        // So nguyen tu: "6GB" khong tinh la co trong "256GB", "5m" khong tinh la co trong "1.5m".
        $thuocTinh = implode(' / ', array_filter(
            [$bienThe->thuoc_tinh_1, $bienThe->thuoc_tinh_2],
            fn (?string $v) => $v !== null && $v !== ''
                && ! preg_match('/(?<![\p{L}\p{N}]|\d[.,])'.preg_quote($v, '/').'(?![\p{L}\p{N}]|[.,]\d)/iu', $bienThe->ten),
        ));

        return $thuocTinh === '' ? $bienThe->ten : $bienThe->ten.' - '.$thuocTinh;
    }

    /** Khoang cach duong chim bay (km) tu mot toa do den cua hang; null khi cua hang chua co toa do. */
    public static function kmGiua(float $viDo, float $kinhDo, \stdClass $cuaHang): ?float
    {
        if ($cuaHang->latitude === null || $cuaHang->longitude === null) {
            return null;
        }

        $a = sin(deg2rad($cuaHang->latitude - $viDo) / 2) ** 2
            + cos(deg2rad($viDo)) * cos(deg2rad((float) $cuaHang->latitude)) * sin(deg2rad($cuaHang->longitude - $kinhDo) / 2) ** 2;

        return 12742 * asin(min(1.0, sqrt($a)));
    }

    /** Bo dau va viet thuong de tim "dien thoai" ra "Điện thoại". */
    public static function khongDau(string $chuoi): string
    {
        return Str::lower(Str::ascii($chuoi));
    }
}
