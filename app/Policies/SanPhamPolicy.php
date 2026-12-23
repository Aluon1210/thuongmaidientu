<?php

namespace App\Policies;

use App\Models\User;

class SanPhamPolicy extends DanhMucPolicy
{
    protected const CHU_THE = 'SanPham';

    public function nhapTonDauKy(User $user): bool
    {
        return $this->oGoc($user, 'NhapTonDauKy');
    }
}
