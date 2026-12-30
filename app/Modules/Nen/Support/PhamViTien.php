<?php

namespace App\Modules\Nen\Support;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Moi lan tinh tong tien chi trong mot nuoc (OpenSpec da-quoc-gia, dac ta tien-te). Lua chon nam trong phien
 * dang nhap; nuoc ngoai pham vi nguoi xem thi bo qua.
 */
final class PhamViTien
{
    private const KHOA = 'nuoc_tien';

    /** @return array<int, string> id don vi nuoc => ten, chi nuoc co don vi trong pham vi nguoi xem */
    public static function nuocThayDuoc(User $user): array
    {
        return OrgUnit::query()->where('type', OrgUnitType::Country->value)
            ->whereIn('id', OrgUnit::queryVisibleTo($user)->select('org_units.quoc_gia_id'))
            ->orderBy('id')->pluck('name', 'id')->all();
    }

    /** Nuoc dang xem; null khi nguoi nay khong co don vi nao. $chon hop le thi duoc nho lai. */
    public static function nuoc(User $user, ?int $chon = null): ?int
    {
        $duoc = self::nuocThayDuoc($user);

        if ($chon !== null && isset($duoc[$chon])) {
            session([self::KHOA => $chon]);
        }

        $nho = (int) session(self::KHOA);

        return isset($duoc[$nho]) ? $nho : array_key_first($duoc);
    }

    /**
     * Moi don vi cua mot nuoc. Doanh nghiep khong thuoc nuoc nao: chung tu cu ghi o do tinh cho Viet Nam.
     *
     * @return Builder<OrgUnit>
     */
    public static function donVi(?int $nuocId): Builder
    {
        $laVN = $nuocId !== null && OrgUnit::query()->whereKey($nuocId)->where('ma_quoc_gia', 'VN')->exists();

        return OrgUnit::query()->where(fn (Builder $q) => $q->where('org_units.quoc_gia_id', $nuocId ?? 0)
            ->when($laVN, fn (Builder $q) => $q->orWhereNull('org_units.quoc_gia_id')));
    }

    /**
     * Chi giu dong cua nuoc dang xem. Nguoi khong co don vi nao (nuoc null) thi truy van von da rong.
     *
     * @template T of \Illuminate\Contracts\Database\Query\Builder
     *
     * @param  T  $query
     * @return T
     */
    public static function loc($query, User $user, string $cot = 'don_vi_id')
    {
        $nuoc = self::nuoc($user);

        if ($nuoc !== null) {
            $query->whereIn($cot, self::donVi($nuoc)->select('org_units.id'));
        }

        return $query;
    }

    public static function tienTe(User $user): string
    {
        return OrgUnit::tienTeCua(self::nuoc($user));
    }
}
