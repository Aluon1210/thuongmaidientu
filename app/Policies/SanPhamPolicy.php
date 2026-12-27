<?php

namespace App\Policies;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\User;

class SanPhamPolicy extends DanhMucPolicy
{
    protected const CHU_THE = 'SanPham';

    /**
     * Tao: thu kho o dau cung duoc; vai tro khac (quan ly) phai dang lam o cap tren cua hang va kho.
     * Sua, xoa giu nguyen o DanhMucPolicy (chi o don vi goc, vai tro mau khong co quyen).
     */
    public function create(User $user): bool
    {
        $cap = $user->activeUnit()?->type;

        return $cap !== null && $user->can('Create:SanPham')
            && ($user->hasRole('Thủ kho') || ! in_array($cap, [OrgUnitType::Store, OrgUnitType::Warehouse], true));
    }

    /** Chon hang vao cua hang: khong can o don vi goc; pham vi do ChonSanPham kiem. */
    public function chonHang(User $user): bool
    {
        return $user->can('ChonHang:SanPham');
    }

    public function nhapTonDauKy(User $user): bool
    {
        return $this->oGoc($user, 'NhapTonDauKy');
    }
}
