<?php

namespace App\Modules\BaoCao\Support;

use App\Models\OrgUnit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cach tinh dung chung cho bang tong quan va xep hang cua hang, de hai noi khong lech so.
 * $loc la gia tri bo loc gui tu trinh duyet, chua duoc kiem tra: ky, tu, den, don_vi_id.
 */
final class BaoCaoBanHang
{
    public const QUYEN_TONG_QUAN = 'View:TongQuan';

    public const KY = ['thang-nay' => 'Tháng này', 'thang-truoc' => 'Tháng trước', 'khac' => 'Khoảng ngày'];

    private const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * Don vi duoc tinh so: pham vi cua nguoi xem, giao voi don vi da chon. Chon ngoai pham vi thi rong.
     *
     * @param  array<string, mixed>  $loc
     * @return EloquentBuilder<OrgUnit>
     */
    public static function phamVi(User $user, array $loc): EloquentBuilder
    {
        $phamVi = OrgUnit::queryVisibleTo($user);
        $chon = $loc['don_vi_id'] ?? null;

        if (blank($chon)) {
            return $phamVi;
        }

        $donVi = is_numeric($chon) ? OrgUnit::query()->whereKey((int) $chon)->first() : null;

        return $donVi === null
            ? $phamVi->whereRaw('1 = 0')
            : $phamVi->whereIn('org_units.id', OrgUnit::queryWithin($donVi)->select('org_units.id'));
    }

    /**
     * Don hoan thanh trong ky. Don tra hang la don am co don_goc_id: tinh vao tien, khong tinh vao so don.
     *
     * @param  array<string, mixed>  $loc
     */
    public static function donHoanThanh(array $loc): Builder
    {
        [$tu, $den] = self::khoangThoiGian($loc);

        return DB::table('don_hang')
            ->where('don_hang.trang_thai', 'hoan_thanh')
            ->where('don_hang.hoan_thanh_luc', '>=', $tu)
            ->where('don_hang.hoan_thanh_luc', '<', $den);
    }

    /**
     * Dau va cuoi (khong gom) cua ky theo gio Viet Nam, doi sang gio luu trong co so du lieu.
     *
     * @param  array<string, mixed>  $loc
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private static function khoangThoiGian(array $loc): array
    {
        $thangNay = CarbonImmutable::now(self::GIO)->startOfMonth();
        // Bo loc nam tren duong dan: ngay viet sai thi coi nhu de trong.
        $ngay = fn (mixed $giaTri): ?CarbonImmutable => is_string($giaTri) && filled($giaTri)
            ? rescue(fn () => CarbonImmutable::parse($giaTri, self::GIO)->startOfDay(), null, false)
            : null;

        [$tu, $den] = match ($loc['ky'] ?? 'thang-nay') {
            'thang-truoc' => [$thangNay->subMonth(), $thangNay],
            'khac' => [
                $ngay($loc['tu'] ?? null) ?? $thangNay->setDate(2000, 1, 1),
                ($ngay($loc['den'] ?? null) ?? CarbonImmutable::now(self::GIO)->startOfDay())->addDay(),
            ],
            default => [$thangNay, $thangNay->addMonth()],
        };

        return [$tu->utc(), $den->utc()];
    }
}
