<?php

namespace App\Modules\NoiDung\Policies;

use App\Modules\Nen\Models\User;
use App\Policies\DanhMucPolicy;
use Illuminate\Database\Eloquent\Model;

/** Nhu danh muc chung, them khoi phuc tu thung rac. Khong co xoa han. */
class BaiVietPolicy extends DanhMucPolicy
{
    protected const CHU_THE = 'BaiViet';

    public function restore(User $user, Model $model): bool
    {
        return $this->oGoc($user, 'Restore');
    }
}
