<?php

namespace App\Modules\DonTrucTuyen\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Hang dang giu cho don truc tuyen cho xac nhan (the KHO-19). Con ban duoc = ton - so dang giu.
 * Khong luu o dau: tinh tu trang thai don, nen don huy hay da xac nhan tu het giu.
 */
class GiuHang
{
    /**
     * Trong giao dich thi doc co khoa chia se de thay don vua luu (anh chup co the cu hon khoa ton):
     * noi goi khoa ton (GhiKho::khoa) truoc roi moi goi.
     *
     * @param  array<int, int>  $donVi
     * @param  iterable<int, int>  $bienThe
     * @return array<int, array<int, int>> [don_vi_id => [bien_the_id => so dang giu]]
     */
    public static function theo(array $donVi, iterable $bienThe): array
    {
        $q = self::truyVan($donVi)->whereIn('ct.bien_the_id', collect($bienThe));
        if (DB::transactionLevel() > 0) {
            $q->sharedLock();
        }

        $giu = [];
        foreach ($q->get() as $d) {
            $giu[(int) $d->don_vi_id][(int) $d->bien_the_id] = (int) $d->so;
        }

        return $giu;
    }

    /**
     * Chi giu lai dong ton_kho con ban duoc.
     *
     * @param  Builder  $q  truy van co bang ton_kho
     * @param  array<int, int>  $donVi
     */
    public static function conHang(Builder $q, array $donVi): Builder
    {
        return $q->leftJoinSub(self::truyVan($donVi), 'giu_hang', fn (JoinClause $noi) => $noi
            ->on('giu_hang.don_vi_id', '=', 'ton_kho.don_vi_id')
            ->on('giu_hang.bien_the_id', '=', 'ton_kho.bien_the_id'))
            ->whereRaw('ton_kho.so_luong > coalesce(giu_hang.so, 0)');
    }

    /** @param  array<int, int>  $donVi  loc theo cua hang de dung chi muc (don_vi_id, trang_thai) */
    private static function truyVan(array $donVi): Builder
    {
        return DB::table('don_hang as dh')
            ->join('chi_tiet_don_hang as ct', 'ct.don_hang_id', '=', 'dh.id')
            ->whereIn('dh.don_vi_id', $donVi)
            ->where('dh.trang_thai', 'cho_xac_nhan')
            ->where('dh.kenh', 'truc_tuyen')
            ->groupBy('dh.don_vi_id', 'ct.bien_the_id')
            ->selectRaw('dh.don_vi_id, ct.bien_the_id, sum(ct.so_luong) as so');
    }
}
