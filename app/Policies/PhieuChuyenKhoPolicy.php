<?php

namespace App\Policies;

use App\Models\PhieuChuyenKho;
use App\Modules\Nen\Models\User;

/**
 * Phieu chuyen kho: xem khi co noi gui hoac noi nhan trong pham vi; sua khi con ban nhap, la nguoi lap; khong xoa.
 * Viet tay, khong de Shield sinh lai. Ham phai co du: Filament cho phep neu quy tac thieu ham.
 * Chu doanh nghiep vuot qua quy tac nay, nen dieu kien trang thai nam trong App\Actions\ChuyenKho va mo hinh.
 */
class PhieuChuyenKhoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PhieuChuyenKho');
    }

    public function view(User $user, PhieuChuyenKho $phieu): bool
    {
        return $user->can('View:PhieuChuyenKho') && ($user->canAccessUnit($phieu->tuDonVi) || $user->canAccessUnit($phieu->denDonVi));
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PhieuChuyenKho');
    }

    public function update(User $user, PhieuChuyenKho $phieu): bool
    {
        return $phieu->trang_thai === 'ban_nhap' && $phieu->nguoi_tao_id === $user->id
            && $user->can('Update:PhieuChuyenKho') && $user->canAccessUnit($phieu->tuDonVi);
    }

    public function delete(User $user, PhieuChuyenKho $phieu): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PhieuChuyenKho $phieu): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, PhieuChuyenKho $phieu): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, PhieuChuyenKho $phieu): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
