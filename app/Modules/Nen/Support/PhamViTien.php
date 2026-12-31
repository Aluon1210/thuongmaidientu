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

    /**
     * Nho trong mot yeu cau, theo nguoi va noi dang lam: moi khoi cua bang tong quan deu hoi lai.
     *
     * @return array<int, string> id don vi nuoc => ten, chi nuoc co don vi trong pham vi nguoi xem
     */
    public static function nuocThayDuoc(User $user): array
    {
        // once() lay khoa tu bien closure dung: dua them don vi dang lam, vi workAt doi noi lam ma giu nguyen doi tuong.
        $dangLam = getPermissionsTeamId();

        return once(fn (): array => self::truyNuocThayDuoc($user, $dangLam));
    }

    /** @return array<int, string> */
    private static function truyNuocThayDuoc(User $user, int|string|null $dangLam): array
    {
        // $dangLam chi de phan biet khoa nho; pham vi doc tu chinh nguoi dung.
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
            // Danh sach id thay cho truy van con: voi truy van con MariaDB doc het don cua tung cua hang
            // thay vi dung chi muc theo ngay, cham gap 10 lan tren 100.000 don (do tai 31/12/2026).
            $query->whereIn($cot, once(fn (): array => self::donVi($nuoc)->pluck('org_units.id')->all()));
        }

        return $query;
    }

    public static function tienTe(User $user): string
    {
        return OrgUnit::tienTeCua(self::nuoc($user));
    }
}
