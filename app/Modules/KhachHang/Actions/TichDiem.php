<?php

namespace App\Modules\KhachHang\Actions;

use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\Nen\Settings\BusinessSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cong diem cho khach khi don hoan thanh (the KH-02). Moi don mot dong tich_diem: rang buoc khong trung cua
 * lich_su_diem giu dieu nay. nguoi_tao_id de trong nghia la he thong tu cong.
 */
class TichDiem
{
    public function __construct(private BusinessSettings $caiDat) {}

    public function handle(DonHoanThanh $suKien): void
    {
        $this->cong($suKien->donHangId);
    }

    /**
     * Cong bu cho don hoan thanh truoc khi co tich diem, theo muc dang dat. Chay lai khong cong them.
     *
     * @return int so don vua duoc cong diem
     */
    public function congBu(): int
    {
        $soDon = 0;
        $this->donDuocTich()
            ->whereNotExists(fn (Builder $q) => $q->from('lich_su_diem')->whereColumn('don_hang_id', 'don_hang.id')->where('ly_do', 'tich_diem'))
            ->select('id')
            ->chunkById(500, function ($don) use (&$soDon): void {
                foreach ($don as $d) {
                    $soDon += $this->cong((int) $d->id);
                }
            });

        return $soDon;
    }

    /**
     * @return int 1 neu vua ghi diem, 0 neu don khong duoc tich hoac da tich roi
     */
    private function cong(int $donHangId): int
    {
        $muc = $this->caiDat->loyalty_amount_per_point;
        $don = $this->donDuocTich()->where('id', $donHangId)->first(['khach_hang_id', 'tong_tien']);
        if ($muc <= 0 || $don === null || $don->tong_tien < $muc) {
            return 0;
        }

        return DB::table('lich_su_diem')->insertOrIgnore([
            'khach_hang_id' => $don->khach_hang_id,
            'don_hang_id' => $donHangId,
            'so_diem' => intdiv((int) $don->tong_tien, $muc),
            'ly_do' => 'tich_diem',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Don tra hang la don am tro ve don goc: tru diem la viec cua the KH-05. */
    private function donDuocTich(): Builder
    {
        return DB::table('don_hang')->where('trang_thai', 'hoan_thanh')->whereNotNull('khach_hang_id')->whereNull('don_goc_id');
    }
}
