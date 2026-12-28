<?php

namespace App\Modules\NoiDung\Actions;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Support\BanNhapChinhSach;
use Illuminate\Support\Facades\DB;

/** Tao ban nhap cac trang chinh sach (the ND-04). Khong dang, khong ghi de bai da co. */
final class TaoTrangChinhSach
{
    public function __construct(private LuuBaiViet $luu) {}

    /** @return int|null so bai vua tao; null khi chua co chu doanh nghiep */
    public function handle(): ?int
    {
        $chu = User::query()->where('is_active', true)->whereIn('id', DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where(['roles.name' => Role::OWNER, 'model_has_roles.model_type' => (new User)->getMorphClass()])
            ->select('model_has_roles.model_id'))->orderBy('id')->first();
        if ($chu === null) {
            return null;
        }
        // Chu chi dat o goc cay; quyen tao bai xet theo don vi dang lam.
        $chu->workAt(OrgUnit::query()->whereNull('parent_id')->first());

        $so = 0;
        foreach (BanNhapChinhSach::danhSach() as $duongDan => $bai) {
            // Ke ca thung rac, dia chi cu va bai chu da doi duong dan nhung giu tieu de.
            if (BaiViet::withTrashed()->where('duong_dan', $duongDan)->orWhere(fn ($q) => $q->where(['loai' => 'trang', 'tieu_de' => $bai['tieu_de']]))->exists()
                || DB::table('duong_dan_bai_viet')->where('duong_dan', $duongDan)->exists()) {
                continue;
            }
            $this->luu->handle(null, $bai + ['duong_dan' => $duongDan, 'loai' => 'trang', 'trang_thai' => 'ban_nhap'], $chu);
            $so++;
        }

        return $so;
    }
}
