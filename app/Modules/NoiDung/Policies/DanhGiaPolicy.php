<?php

namespace App\Modules\NoiDung\Policies;

use App\Modules\Nen\Models\User;
use App\Policies\DanhMucPolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * Danh gia thuoc san pham, khong thuoc cua hang nao, va co email khach: xem cung can dang lam o don vi goc.
 * Update gom duyet, tu choi, tra loi. Khong tao tay. Viet tay, khong de Shield sinh lai.
 */
class DanhGiaPolicy extends DanhMucPolicy
{
    protected const CHU_THE = 'DanhGia';

    public function viewAny(User $user): bool
    {
        return $this->oGoc($user, 'ViewAny');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->oGoc($user, 'View');
    }

    public function create(User $user): bool
    {
        return false;
    }
}
