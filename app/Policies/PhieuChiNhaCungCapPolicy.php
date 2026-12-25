<?php

namespace App\Policies;

use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Models\User;

/**
 * Cong no toan cong ty: xem va ghi can quyen VA dang lam o don vi goc; khong sua; xoa chi chu (vuot qua quy tac).
 * Viet tay, khong de Shield sinh lai. Ham phai co du: Filament cho phep neu quy tac thieu ham.
 */
class PhieuChiNhaCungCapPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->oGoc($user, 'ViewAny');
    }

    public function view(User $user, PhieuChiNhaCungCap $phieu): bool
    {
        return $this->oGoc($user, 'View');
    }

    public function create(User $user): bool
    {
        return $this->oGoc($user, 'Create');
    }

    public function update(User $user, PhieuChiNhaCungCap $phieu): bool
    {
        return false;
    }

    public function delete(User $user, PhieuChiNhaCungCap $phieu): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PhieuChiNhaCungCap $phieu): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, PhieuChiNhaCungCap $phieu): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, PhieuChiNhaCungCap $phieu): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    private function oGoc(User $user, string $thaoTac): bool
    {
        return $user->can($thaoTac.':PhieuChiNhaCungCap') && $user->activeUnit()?->isRoot() === true;
    }
}
