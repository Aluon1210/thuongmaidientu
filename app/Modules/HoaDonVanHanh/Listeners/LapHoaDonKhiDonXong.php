<?php

namespace App\Modules\HoaDonVanHanh\Listeners;

use App\Modules\DonTrucTuyen\Events\DonDaHuy;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Jobs\GuiHoaDon;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use Illuminate\Support\Facades\DB;

/**
 * Nghe DonHoanThanh, DonDaHuy: ghi dong hoa don trong giao dich ban, tra, huy; gui sau khi giao dich xong.
 */
class LapHoaDonKhiDonXong
{
    public function handle(DonHoanThanh $suKien): void
    {
        // Don tra hang khong lap hoa don moi ma dieu chinh hoa don cua don goc (HD-03).
        $donGoc = DonHang::query()->whereKey($suKien->donHangId)->value('don_goc_id');
        if ($donGoc !== null) {
            $this->dieuChinh((int) $donGoc, $suKien->donHangId);

            return;
        }

        // Nuoc chua bat hoa don dien tu thi khong co dong goc, nen tra va huy cung khong dieu chinh gi.
        if (! DonHang::query()->findOrFail($suKien->donHangId)->donVi->batMoDun('hoa_don_dien_tu')) {
            return;
        }

        $this->guiSauGiaoDich(HoaDonDienTu::query()->firstOrCreate(['don_hang_id' => $suKien->donHangId, 'loai' => 'goc'])->id);
    }

    public function huy(DonDaHuy $suKien): void
    {
        $this->dieuChinh($suKien->donHangId, $suKien->donHangId);
    }

    /** Don ban khong co hoa don (lap truoc HD-02, chua hoan thanh) thi khong co gi de dieu chinh. */
    private function dieuChinh(int $donGocId, int $donHangId): void
    {
        $goc = HoaDonDienTu::query()->where(['don_hang_id' => $donGocId, 'loai' => 'goc'])->first();
        if ($goc === null) {
            return;
        }

        // Hoa don da co dong con thi giu nguyen cach cu, khong tron dieu chinh voi thay the.
        $loai = HoaDonDienTu::query()->where('hoa_don_goc_id', $goc->id)->value('loai')
            ?? (config('services.hoa_don_dien_tu.cach_dieu_chinh') === 'thay_the' ? 'thay_the' : 'dieu_chinh');

        $this->guiSauGiaoDich(HoaDonDienTu::query()->firstOrCreate(
            ['don_hang_id' => $donHangId, 'loai' => $loai],
            ['hoa_don_goc_id' => $goc->id],
        )->id);
    }

    private function guiSauGiaoDich(int $id): void
    {
        // rescue: don da luu, hang doi hong thi lich cuoi ngay gui not, khong bao loi cho thu ngan.
        DB::afterCommit(fn () => rescue(function () use ($id): void {
            GuiHoaDon::dispatch($id);
        }));
    }
}
