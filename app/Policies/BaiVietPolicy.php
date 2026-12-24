<?php

namespace App\Policies;

use App\Models\User;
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
