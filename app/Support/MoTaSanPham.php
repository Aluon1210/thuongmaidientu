<?php

namespace App\Support;

use App\Modules\NoiDung\Support\NoiDungBaiViet;
use App\Modules\NoiDung\Support\TheSeo;

/**
 * Mo ta san pham luu o cot san_pham.mo_ta: HTML tu khung soan, hoac van ban thuong nhap truoc khi co khung soan.
 */
final class MoTaSanPham
{
    /** Cot mo_ta kieu TEXT cua MariaDB chua toi da 65.535 byte. */
    public const TOI_DA_BYTE = 65_535;

    /** HTML chua loc, de nap vao khung soan. Van ban cu thi ma hoa va giu cach xuong dong. */
    public static function html(?string $moTa): string
    {
        $moTa = trim((string) $moTa);

        // Khung soan luon mo dau bang mot the khoi; van ban cu thi khong.
        if ($moTa === '' || preg_match('/^<(p|h[1-6]|ul|ol|blockquote|pre|table|hr|img|div|details)\b/i', $moTa) === 1) {
            return $moTa;
        }

        return implode('', array_map(
            fn (string $doan): string => '<p>'.str_replace("\n", '<br>', e(trim($doan))).'</p>',
            preg_split('/\n\s*\n/', str_replace(["\r\n", "\r"], "\n", $moTa)) ?: [],
        ));
    }

    /** HTML da loc, in thang ra trang duoc; rong khi khong co chu hay anh nao. */
    public static function hien(?string $moTa): string
    {
        $html = NoiDungBaiViet::hien(self::html($moTa));

        return TheSeo::chu($html) === '' && ! str_contains($html, '<img') ? '' : $html;
    }
}
