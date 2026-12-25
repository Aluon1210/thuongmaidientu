<?php

namespace App\Actions;

use App\Models\BienThe;
use App\Models\SanPham;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hang cua mot cua hang: chon tu danh muc chung (moi bien the mot dong ton so luong 0) va dat muc ton toi thieu.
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
        $this->kiemCuaHang($nguoi, $donVi, 'chọn hàng');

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

    /**
     * Dat muc ton toi thieu cho hang cua hang da co (QD-07: quan ly dat cho cua hang cua minh).
     * Chi doi cot ton_toi_thieu nen khong qua GhiKho::ghi; van khoa dong theo cung thu tu de khong khoa cheo.
     *
     * @param  array<int|string, mixed>  $muc  [bien_the_id => so nguyen tu 0; 0 = khong canh bao sap het]
     * @return int so dong doi muc
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function datMucToiThieu(User $nguoi, int $donVi, array $muc): int
    {
        $this->kiemCuaHang($nguoi, $donVi, 'đặt mức tồn tối thiểu');

        if ($muc === [] || count($muc) > 500) {
            throw ValidationException::withMessages(['muc' => 'Gửi từ 1 đến 500 mặt hàng.']);
        }

        $so = [];
        foreach ($muc as $bienThe => $giaTri) {
            $giaTri = filter_var($giaTri, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000]]);

            if ($giaTri === false) {
                throw ValidationException::withMessages(['muc' => 'Mức tồn tối thiểu là số nguyên từ 0 đến 1.000.000.']);
            }
            $so[(int) $bienThe] = $giaTri;
        }
        ksort($so);

        return DB::transaction(function () use ($donVi, $so): int {
            $ton = app(GhiKho::class)->khoa($donVi, array_keys($so));

            if ($ton->count() !== count($so)) {
                throw ValidationException::withMessages(['muc' => 'Có mặt hàng cửa hàng chưa chọn. Chọn hàng cho cửa hàng trước rồi đặt mức.']);
            }

            $doi = 0;
            foreach ($so as $bienThe => $moi) {
                if ((int) $ton->get($bienThe)?->ton_toi_thieu !== $moi) {
                    $doi += DB::table('ton_kho')->where(['don_vi_id' => $donVi, 'bien_the_id' => $bienThe])
                        ->update(['ton_toi_thieu' => $moi, 'updated_at' => now()]);
                }
            }

            return $doi;
        }, 5);
    }

    private function kiemCuaHang(User $nguoi, int $donVi, string $viec): void
    {
        $cuaHang = OrgUnit::query()->find($donVi);

        if (! $nguoi->can('chonHang', SanPham::class) || ($cuaHang && ! $nguoi->canAccessUnit($cuaHang))) {
            throw new AuthorizationException("Bạn không có quyền {$viec} cho cửa hàng này.");
        }
        if ($cuaHang?->type !== OrgUnitType::Store || ! $cuaHang->is_active) {
            throw ValidationException::withMessages(['don_vi_id' => 'Chỉ làm được với cửa hàng đang hoạt động.']);
        }
    }
}
