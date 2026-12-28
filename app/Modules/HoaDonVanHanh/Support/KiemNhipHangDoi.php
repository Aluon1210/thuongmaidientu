<?php

namespace App\Modules\HoaDonVanHanh\Support;

use App\Modules\HoaDonVanHanh\Jobs\GhiNhipHangDoi;

/** Chay theo lich (the VH-04): bao khi hang doi dung, roi day nhip moi; kem tong ket loi lap. */
class KiemNhipHangDoi
{
    public const QUA_PHUT = 15;

    public static function chay(): void
    {
        BaoNguoiTruc::tongKet();

        $kho = BaoNguoiTruc::kho();
        // Lan dau (hoac vua xoa bo dem): lay moc hien tai, chua bao.
        $kho->add('nhip-hang-doi', now()->getTimestamp());
        $phut = intdiv(now()->getTimestamp() - (int) $kho->get('nhip-hang-doi'), 60);
        if ($phut >= self::QUA_PHUT) {
            BaoNguoiTruc::bao('hang-doi-dung', 'Hàng đợi dừng', [
                "Việc kiểm nhịp chưa được chạy {$phut} phút. Kiểm tra tiến trình queue:work.",
            ], 60);
        }

        GhiNhipHangDoi::dispatch();
    }
}
