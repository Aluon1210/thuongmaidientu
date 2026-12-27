<?php

namespace App\Modules\DonTrucTuyen\Policies;

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;

/**
 * Don truc tuyen: xem va xu ly theo quyen VA pham vi don vi; khong tao, sua, xoa tay.
 * Viet tay, khong de Shield sinh lai. Ham phai co du: Filament cho phep neu quy tac thieu ham.
 * Chu doanh nghiep vuot qua quy tac nay, nen dieu kien trang thai nam trong App\Modules\DonTrucTuyen\Actions\XuLyDonHang.
 */
class DonHangPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:DonHang');
    }

    public function view(User $user, DonHang $don): bool
    {
        return $user->can('View:DonHang') && $user->canAccessUnit($don->donVi) && ! in_array($don->trang_thai, DonHang::CHUA_TRA, true);
    }

    public function xuLy(User $user, DonHang $don): bool
    {
        return $user->can(XuLyDonHang::QUYEN) && $user->canAccessUnit($don->donVi);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, DonHang $don): bool
    {
        return false;
    }

    public function delete(User $user, DonHang $don): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, DonHang $don): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, DonHang $don): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, DonHang $don): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
