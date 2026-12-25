<?php

namespace App\Support;

use App\Models\BienDongKho;
use App\Models\TonKho;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Doi soat: ton_kho.so_luong phai bang tong bien_dong_kho.so_luong.
 */
class DoiSoatKho
{
    /**
     * Cac cap don vi, bien the bi lech trong pham vi nguoi xem.
     * Moi dong: id (so thu tu, chi de hien thi), don_vi_id, bien_the_id, so_luong (ton), tong_so_kho.
     *
     * Mot cau truy van duy nhat nen thay cung mot thoi diem: giao dich ghi kho dang do khong tao lech gia.
     * shortcut: cong toan bo so kho moi lan chay; so lon thi can chot so du dinh ky.
     *
     * @return Builder<TonKho>
     *
     * @throws AuthorizationException
     */
    public static function lech(User $nguoi): Builder
    {
        if (! $nguoi->can('viewAny', BienDongKho::class)) {
            throw new AuthorizationException('Bạn không có quyền xem sổ kho.');
        }

        $donVi = OrgUnit::queryVisibleTo($nguoi)->select('id');
        $ton = DB::table('ton_kho')->whereIn('don_vi_id', $donVi)
            ->selectRaw('don_vi_id, bien_the_id, so_luong as ton, 0 as so_kho');
        $so = DB::table('bien_dong_kho')->whereIn('don_vi_id', $donVi)
            ->selectRaw('don_vi_id, bien_the_id, 0 as ton, so_luong as so_kho');

        $lech = DB::query()->fromSub($ton->unionAll($so), 'gop')
            ->selectRaw('ROW_NUMBER() OVER (ORDER BY don_vi_id, bien_the_id) as id, don_vi_id, bien_the_id, SUM(ton) as so_luong, SUM(so_kho) as tong_so_kho')
            ->groupBy('don_vi_id', 'bien_the_id')
            ->havingRaw('SUM(ton) <> SUM(so_kho)');

        return TonKho::query()->fromSub($lech, 'ton_kho')->withCasts(['tong_so_kho' => 'integer'])->orderBy('id');
    }
}
