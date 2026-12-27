<?php

namespace App\Modules\HoaDonVanHanh\Jobs;

use App\Modules\HoaDonVanHanh\Support\BaoNguoiTruc;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Viec nho ghi moc thoi gian: moc cu nghia la hang doi khong chay (the VH-04). */
class GhiNhipHangDoi implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        BaoNguoiTruc::kho()->forever('nhip-hang-doi', now()->getTimestamp());
    }
}
