<?php

namespace App\Policies;

use App\Modules\Nen\Models\User;

class SanPhamPolicy extends DanhMucPolicy
{
    protected const CHU_THE = 'SanPham';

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
