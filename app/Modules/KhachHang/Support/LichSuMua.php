<?php

namespace App\Modules\KhachHang\Support;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use App\Modules\DonTrucTuyen\Support\TraCuuHoaDon;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Lich su mua cua mot khach (the KH-01): don trong pham vi co ca tien; don noi khac chi hien nhu tra cuu hoa don
 * (QUAY-11) va chi voi nguoi co quyen do. Khong co gia von.
 */
class LichSuMua
{
    public const TOI_DA = 50;

    /**
     * @return array{don: list<array{ma: string, ngay: string, cua_hang: string, trong_pham_vi: bool, trang_thai: string|null, tong_tien: int|null, tien_te: string, mon: list<array<string, mixed>>}>, con_nua: bool}
     *
     * @throws AuthorizationException
     */
    public static function cua(User $nguoi, KhachHang $khach): array
    {
        Gate::forUser($nguoi)->authorize('view', $khach);

        $phamVi = OrgUnit::queryVisibleTo($nguoi)->pluck('id')->all();
        $xemNoiKhac = $nguoi->can(TraCuuHoaDon::QUYEN);

        $don = DB::table('don_hang')
            ->join('org_units', 'org_units.id', '=', 'don_hang.don_vi_id')
            ->where('don_hang.khach_hang_id', $khach->id)
            // Don tra chi tinh vao so da tra cua don goc.
            ->whereNull('don_hang.don_goc_id')
            // Don web chua tra tien chua phai don mua.
            ->whereNotIn('don_hang.trang_thai', DonHang::CHUA_TRA)
            ->where(fn (Builder $q) => $q->whereIn('don_hang.don_vi_id', $phamVi)
                ->when($xemNoiKhac, fn (Builder $q) => $q->orWhere('don_hang.trang_thai', 'hoan_thanh')))
            ->orderByRaw('coalesce(don_hang.hoan_thanh_luc, don_hang.created_at) desc')->orderByDesc('don_hang.id')
            ->limit(self::TOI_DA + 1)
            ->get(['don_hang.id', 'don_hang.don_vi_id', 'don_hang.trang_thai', 'don_hang.tong_tien', 'don_hang.hoan_thanh_luc', 'don_hang.created_at', 'org_units.name as cua_hang']);

        $conNua = $don->count() > self::TOI_DA;
        $don = $don->take(self::TOI_DA);
        $trong = $don->whereIn('don_vi_id', $phamVi)->pluck('id')->all();
        $mon = TraCuuHoaDon::mon($don->pluck('id')->all(), $trong);

        return [
            'don' => array_values($don->map(function (\stdClass $d) use ($trong, $mon): array {
                $duoc = in_array($d->id, $trong);
                $xong = $d->trang_thai === 'hoan_thanh';

                return [
                    'ma' => TienIch::ma((int) $d->id),
                    'ngay' => TienIch::ngay($d->hoan_thanh_luc ?? $d->created_at),
                    'cua_hang' => (string) $d->cua_hang,
                    'trong_pham_vi' => $duoc,
                    'trang_thai' => $duoc ? (DonCuaKhach::TRANG_THAI[$d->trang_thai] ?? $d->trang_thai) : null,
                    'tong_tien' => $duoc ? (int) $d->tong_tien : null,
                    'tien_te' => OrgUnit::tienTeCua((int) $d->don_vi_id),
                    // Don chua xong hay da huy thi khong con bao hanh.
                    'mon' => array_map(fn (array $m): array => $xong ? $m : ['bao_hanh_den' => null, 'con_bao_hanh' => null] + $m, $mon[$d->id] ?? []),
                ];
            })->all()),
            'con_nua' => $conNua,
        ];
    }
}
