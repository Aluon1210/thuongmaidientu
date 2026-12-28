<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * So lieu "Cong viec cua toi" o trang tai khoan cua nhan vien: ca dang mo va don minh ban (cach tinh
 * dung chung voi BC-01, da tru don tra).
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
                'da_thu' => (int) DB::table('thanh_toan')->where(['ca_lam_id' => $ca->id, 'trang_thai' => 'da_thanh_toan'])->whereIn('hinh_thuc', GhiThanhToan::TRONG_KET)->sum('so_tien'),
            ],
            'hom_nay' => self::donDaBan($nguoi, $homNay, $homNay->addDay()),
            'thang_nay' => self::donDaBan($nguoi, $homNay->startOfMonth(), $homNay->startOfMonth()->addMonth()),
        ];
    }

    /** @return array{so_don: int, tien: int} */
    private static function donDaBan(User $nguoi, CarbonImmutable $tu, CarbonImmutable $den): array
    {
        $hang = BaoCaoBanHang::theoNguoiBan(
            BaoCaoBanHang::donHoanThanhTrongKhoang($tu->utc(), $den->utc()),
            User::query()->whereKey($nguoi->id),
        )->first();

        return ['so_don' => (int) $hang['so_don'], 'tien' => (int) $hang['tien']];
    }
}
