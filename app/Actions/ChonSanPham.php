<?php

namespace App\Actions;

use App\Enums\OrgUnitType;
use App\Models\BienThe;
use App\Models\OrgUnit;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cua hang chon san pham tu danh muc chung: moi bien the mot dong ton so luong 0.
 * Khong doi so ton nen khong ghi so kho; hang that ve qua phieu nhap.
 */
class ChonSanPham
{
    /**
     * Bien the duoc chon: dang ban, cua san pham con kinh doanh. Man hinh chon dung chung truy van nay.
     *
     * @return Builder<BienThe>
     */
    public static function chonDuoc(): Builder
    {
        return BienThe::query()
            ->where('dang_hoat_dong', true)
            ->whereHas('sanPham', fn (Builder $q) => $q->where('dang_hoat_dong', true));
    }

    /**
     * @param  array<int, int>  $bienThe  id bien the
     * @return int so dong ton moi tao; bien the da co thi giu nguyen
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $nguoi, int $donVi, array $bienThe): int
    {
        $cuaHang = OrgUnit::query()->find($donVi);

        if (! $nguoi->can('chonHang', SanPham::class) || ($cuaHang && ! $nguoi->canAccessUnit($cuaHang))) {
            throw new AuthorizationException('Bạn không có quyền chọn sản phẩm cho cửa hàng này.');
        }
        if ($cuaHang?->type !== OrgUnitType::Store || ! $cuaHang->is_active) {
            throw ValidationException::withMessages(['don_vi_id' => 'Chỉ chọn hàng cho cửa hàng đang hoạt động.']);
        }

        $bienThe = array_unique(array_map(intval(...), $bienThe));
        sort($bienThe);

        if ($bienThe === [] || count($bienThe) > 500) {
            throw ValidationException::withMessages(['bien_the' => 'Chọn từ 1 đến 500 mặt hàng.']);
        }
        if (self::chonDuoc()->whereKey($bienThe)->count() !== count($bienThe)) {
            throw ValidationException::withMessages(['bien_the' => 'Có mặt hàng không còn bán. Tải lại trang rồi chọn lại.']);
        }

        $moc = ['created_at' => now(), 'updated_at' => now()];

        // Khoa khong trung lo viec chon lai va hai nguoi cung chon.
        return DB::transaction(fn (): int => DB::table('ton_kho')->insertOrIgnore(array_map(
            fn (int $id): array => ['don_vi_id' => $donVi, 'bien_the_id' => $id, 'so_luong' => 0, 'gia_von_binh_quan' => 0, ...$moc],
            $bienThe,
        )), 5);
    }
}
