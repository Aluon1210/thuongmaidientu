<?php

namespace App\Policies;

use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Danh muc dung chung toan doanh nghiep: xem theo quyen; tao, sua, xoa can quyen VA dang lam o don vi goc.
 * Viet tay, khong de Shield sinh lai. Ham phai co du: Filament cho phep neu quy tac thieu ham.
 * Viec chan xoa du lieu dang dung nam o lop du lieu, vi chu doanh nghiep vuot qua quy tac phan quyen.
 */
abstract class DanhMucPolicy
{
    /** Phan sau cua ten quyen, vi du "SanPham" trong "Create:SanPham". */
    protected const CHU_THE = '';

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:'.static::CHU_THE);
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can('View:'.static::CHU_THE);
    }

    public function create(User $user): bool
    {
        return $this->oGoc($user, 'Create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->oGoc($user, 'Update');
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->oGoc($user, 'Delete');
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Model $model): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, Model $model): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    protected function oGoc(User $user, string $thaoTac): bool
    {
        return $user->can($thaoTac.':'.static::CHU_THE) && $user->activeUnit()?->isRoot() === true;
    }
}
