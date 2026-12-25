<?php

namespace App\Modules\Nen\Policies;

use App\Modules\Nen\Actions\ChamCong as NghiepVu;
use App\Modules\Nen\Models\ChamCong;
use App\Modules\Nen\Models\User;

/**
 * Viet tay, khong de Shield sinh lai. Chu doanh nghiep vuot qua quy tac nay, nen dieu kien
 * "khong tu sua gio cua minh" nam o App\Modules\Nen\Actions\ChamCong::sua.
 */
class ChamCongPolicy
{
    public function update(User $nguoi, ChamCong $luot): bool
    {
        return $nguoi->can(NghiepVu::QUYEN) && ChamCong::query()->trongPhamVi($nguoi)->whereKey($luot->id)->exists();
    }
}
