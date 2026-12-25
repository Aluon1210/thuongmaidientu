<?php

namespace App\Modules\Nen\Support;

/**
 * So dien thoai khach: chi giu chu so, dau 0 (docs/nghiep-vu.md muc 15).
 */
final class SoDienThoai
{
    public const DANG = '/^0\d{9}$/';

    public static function chuanHoa(string $so): string
    {
        $soSach = preg_replace('/[\s.\-()]+/', '', $so) ?? '';

        return preg_replace('/^\+?84(?=\d{9}$)/', '0', $soSach) ?? $soSach;
    }
}
