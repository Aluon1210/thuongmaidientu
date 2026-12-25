<?php

namespace App\Policies;

use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\User;

/**
 * Phieu nhap hang: quyen VA pham vi don vi; chi sua khi con ban nhap; khong xoa.
 * Viet tay, khong de Shield sinh lai. Ham phai co du: Filament cho phep neu quy tac thieu ham.
 * Chu doanh nghiep vuot qua quy tac nay, nen dieu kien trang thai nam trong App\Actions\NhapHang va mo hinh.
 */
class PhieuNhapHangPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PhieuNhapHang');
    }

    public function view(User $user, PhieuNhapHang $phieu): bool
    {
        return $user->can('View:PhieuNhapHang') && $user->canAccessUnit($phieu->donVi);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PhieuNhapHang');
    }

    public function update(User $user, PhieuNhapHang $phieu): bool
    {
        return $user->can('Update:PhieuNhapHang') && $user->canAccessUnit($phieu->donVi) && $phieu->trang_thai === 'ban_nhap';
    }

    public function delete(User $user, PhieuNhapHang $phieu): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PhieuNhapHang $phieu): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, PhieuNhapHang $phieu): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, PhieuNhapHang $phieu): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
