<?php

namespace App\Modules\DonTrucTuyen\Actions;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Settings\BusinessSettings;
use Illuminate\Support\Facades\Cache;

/**
 * Nhac cua hang khi don truc tuyen cho xac nhan qua lau (the WEB-06), chay theo lich o routes/console.php.
 */
class NhacDonCho
{
    /** Moi cua hang duoc nhac mot don nhieu nhat mot lan trong khoang nay. */
    private const NHAC_LAI_SAU_GIO = 24;

    public function __construct(private BusinessSettings $caiDat) {}

    /** @return int so don vua nhac */
    public function gui(): int
    {
        $soDon = 0;
        $don = DonHang::query()
            ->with('donVi')
            ->where('kenh', 'truc_tuyen')
            ->where('trang_thai', 'cho_xac_nhan')
            ->where('created_at', '<=', now()->subMinutes($this->caiDat->phut_nhac_don_cho));

        foreach ($don->lazyById(200) as $d) {
            // Kem cua hang dang giu: don chuyen noi khac thi noi moi van duoc nhac.
            $khoa = 'nhac-don-cho:'.$d->id.':'.$d->don_vi_id;
            if (! Cache::add($khoa, true, now()->addHours(self::NHAC_LAI_SAU_GIO))) {
                continue;
            }

            // Mot don loi khong lam cac don sau mat luot nhac; don loi duoc nhac lai o lan chay toi.
            $xong = rescue(function () use ($d): bool {
                XuLyDonHang::baoCuaHang($d, 'Đơn chờ xác nhận quá lâu');

                return true;
            }, false);
            $xong ? $soDon++ : Cache::forget($khoa);
        }

        return $soDon;
    }
}
