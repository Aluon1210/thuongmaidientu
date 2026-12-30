<?php

namespace App\Modules\KhachHang\Actions;

use App\Modules\DonTrucTuyen\Events\DonDaHuy;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Settings\BusinessSettings;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cong diem cho khach khi don hoan thanh (the KH-02), thu hoi khi don da thu tien bi huy hoac hang bi tra lai (the KH-05). Moi don mot dong tich_diem: rang buoc khong trung cua
 * lich_su_diem giu dieu nay. nguoi_tao_id de trong nghia la he thong tu cong.
 */
class TichDiem
{
    public function __construct(private BusinessSettings $caiDat) {}

    public function handle(DonHoanThanh $suKien): void
    {
        $this->cong($suKien->donHangId);
        $this->traHang($suKien->donHangId);
    }

    /**
     * Don tra: mot dong tra_hang gom diem da doi duoc tra lai tru diem da tich bi thu hoi, theo so da ghi trong so diem cua don goc.
     * Chia luy ke tren tien hang nhu TraHang chia tien, nen tra het thi diem ve dung nhu truoc khi mua.
     */
    private function traHang(int $donTraId): void
    {
        $tra = DB::table('don_hang')->where(['id' => $donTraId, 'trang_thai' => 'hoan_thanh'])->whereNotNull(['don_goc_id', 'khach_hang_id'])
            ->first(['don_goc_id', 'khach_hang_id', 'nguoi_tao_id']);
        if ($tra === null) {
            return;
        }

        // Doc co khoa de thay don tra may khac vua ghi; TraHang da giu san cac khoa nay. Sau do nhu DoiDiem::tru: khach roi so diem.
        $goc = DB::table('don_hang')->where('id', $tra->don_goc_id)->lockForUpdate()->value('tien_hang');
        $daTra = DB::table('don_hang')->where(['don_goc_id' => $tra->don_goc_id, 'trang_thai' => 'hoan_thanh'])->lockForUpdate()->pluck('tien_hang', 'id');
        DB::table('khach_hang')->where('id', $tra->khach_hang_id)->lockForUpdate()->value('id');
        $so = DB::table('lich_su_diem')->whereIn('don_hang_id', [$tra->don_goc_id, ...$daTra->keys()->diff([$donTraId])])
            ->lockForUpdate()->get(['so_diem', 'ly_do'])->groupBy('ly_do')->map(fn ($dong): int => (int) $dong->sum('so_diem'));

        // tich_diem la so duong, doi_diem la so am; dong tra_hang la so doi cua ca hai theo phan da tra.
        $phan = fn (string $lyDo): int => (int) $goc === 0 ? 0 : BigInteger::of($so[$lyDo] ?? 0)->multipliedBy((int) $daTra->sum())
            ->dividedBy((int) $goc, RoundingMode::Down)->toInt();
        $diem = $phan('tich_diem') + $phan('doi_diem') - ($so['tra_hang'] ?? 0);
        if ($diem === 0) {
            return;
        }

        DB::table('lich_su_diem')->insertOrIgnore([
            'khach_hang_id' => $tra->khach_hang_id,
            'don_hang_id' => $donTraId,
            'so_diem' => $diem,
            'ly_do' => 'tra_hang',
            'nguoi_tao_id' => $tra->nguoi_tao_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Huy don: mot dong huy_don bang so doi cua diem da tich va diem da doi o chinh don do, theo so da ghi trong so diem.
     * Diem co the am neu khach da tieu diem vua tich.
     */
    public function thuHoi(DonDaHuy $suKien): void
    {
        $don = DB::table('don_hang')->where(['id' => $suKien->donHangId, 'trang_thai' => 'da_huy'])->whereNotNull('khach_hang_id')
            ->first(['id', 'khach_hang_id', 'nguoi_huy_id']);
        if ($don === null) {
            return;
        }

        // Cung thu tu khoa voi DoiDiem::tru: khach roi moi den so diem.
        DB::table('khach_hang')->where('id', $don->khach_hang_id)->lockForUpdate()->value('id');
        $diem = (int) DB::table('lich_su_diem')->where('don_hang_id', $don->id)->whereIn('ly_do', ['tich_diem', 'doi_diem'])
            ->lockForUpdate()->sum('so_diem');
        if ($diem === 0) {
            return;
        }

        DB::table('lich_su_diem')->insertOrIgnore([
            'khach_hang_id' => $don->khach_hang_id,
            'don_hang_id' => $don->id,
            'so_diem' => -$diem,
            'ly_do' => 'huy_don',
            'nguoi_tao_id' => $don->nguoi_huy_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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

    /** Don tra hang la don am tro ve don goc, khong tich diem: xem traHang(). */
    private function donDuocTich(): Builder
    {
        return DB::table('don_hang')->where('trang_thai', 'hoan_thanh')->whereNotNull('khach_hang_id')->whereNull('don_goc_id')
            ->whereIn('don_vi_id', OrgUnit::idCoMoDun('diem_thanh_vien'));
    }
}
