<?php

namespace App\Modules\BaoHanh\Policies;

use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use App\Modules\Nen\Models\User;

class PhieuBaoHanhPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->can('ViewAny:PhieuBaoHanh');
    }

    public function view(User $user, PhieuBaoHanh $phieu): bool
    {
        return $user->is_active && $user->can('View:PhieuBaoHanh') && $user->canAccessUnit($phieu->donVi)
            && ($user->activeRole()?->name !== 'Kỹ thuật viên' || $phieu->nguoi_phu_trach_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->can('Create:PhieuBaoHanh') && $user->can('TraCuu:DonHang');
    }

    public function xuLy(User $user, PhieuBaoHanh $phieu): bool
    {
        return $this->view($user, $phieu) && $user->can('XuLy:PhieuBaoHanh');
    }

    public function traMay(User $user, PhieuBaoHanh $phieu): bool
    {
        return $this->view($user, $phieu) && $user->can('TraMay:PhieuBaoHanh');
    }

    public function update(User $user, PhieuBaoHanh $phieu): bool
    {
        return false;
    }

    public function delete(User $user, PhieuBaoHanh $phieu): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PhieuBaoHanh $phieu): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, PhieuBaoHanh $phieu): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, PhieuBaoHanh $phieu): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
