<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * So lieu "Cong viec cua toi" o trang tai khoan cua nhan vien: ca dang mo va don minh ban.
 * shortcut: dem don hoan_thanh theo nguoi_ban_id, chua tru don tra (QUAY-10); BC-01 lam so doanh so chinh thuc thi doi sang dung chung.
 */
class CongViecCuaToi
{
    private const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * @return array{ca: array{cua_hang: string, mo_luc: string, tien_dau_ca: int, da_thu: int}|null, hom_nay: array{so_don: int, tien: int}, thang_nay: array{so_don: int, tien: int}}
     */
    public static function cua(User $nguoi): array
    {
        $ca = app(CaLamViec::class)->dangMo($nguoi);
        $homNay = CarbonImmutable::now(self::GIO)->startOfDay();

        return [
            'ca' => $ca === null ? null : [
                'cua_hang' => $ca->donVi->name,
                'mo_luc' => $ca->mo_luc->timezone(self::GIO)->format('H:i d/m'),
                'tien_dau_ca' => (int) $ca->tien_dau_ca,
                'da_thu' => (int) DB::table('thanh_toan')->where('ca_lam_id', $ca->id)->whereIn('hinh_thuc', GhiThanhToan::TRONG_KET)->sum('so_tien'),
            ],
            'hom_nay' => self::donDaBan($nguoi, $homNay, $homNay->addDay()),
            'thang_nay' => self::donDaBan($nguoi, $homNay->startOfMonth(), $homNay->startOfMonth()->addMonth()),
        ];
    }

    /** @return array{so_don: int, tien: int} */
    private static function donDaBan(User $nguoi, CarbonImmutable $tu, CarbonImmutable $den): array
    {
        $dong = DB::table('don_hang')
            ->where('nguoi_ban_id', $nguoi->id)
            ->where('trang_thai', 'hoan_thanh')
            ->where('hoan_thanh_luc', '>=', $tu->utc())
            ->where('hoan_thanh_luc', '<', $den->utc())
            ->selectRaw('count(*) as so_don, coalesce(sum(tong_tien), 0) as tien')
            ->first();

        return ['so_don' => (int) $dong->so_don, 'tien' => (int) $dong->tien];
    }
}
