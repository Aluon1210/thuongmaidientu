<?php

namespace App\Modules\HoaDonVanHanh\Listeners;

use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Jobs\GuiHoaDon;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use Illuminate\Support\Facades\DB;

/**
 * Nghe DonHoanThanh: ghi dong hoa don trong giao dich ban, gui sau khi giao dich xong.
 */
class LapHoaDonKhiDonXong
{
    public function handle(DonHoanThanh $suKien): void
    {
        // Don tra hang khong lap hoa don moi; dieu chinh hoa don goc la the HD-03.
        if (DonHang::query()->whereKey($suKien->donHangId)->value('don_goc_id') !== null) {
            return;
        }

        $id = HoaDonDienTu::query()->firstOrCreate(['don_hang_id' => $suKien->donHangId])->id;
        // rescue: don da luu, hang doi hong thi lich cuoi ngay gui not, khong bao loi cho thu ngan.
        DB::afterCommit(fn () => rescue(function () use ($id): void {
            GuiHoaDon::dispatch($id);
        }));
    }
}
