<?php

namespace App\Policies;

use App\Models\BienDongKho;
use App\Modules\Nen\Models\User;

/**
 * So kho: xem theo quyen VA pham vi don vi; khong tao, sua, xoa tay.
 * Viet tay, khong de Shield sinh lai. Ham phai co du: Filament cho phep neu quy tac thieu ham.
 */
class BienDongKhoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:BienDongKho');
    }

    public function view(User $user, BienDongKho $dong): bool
    {
        return $user->can('View:BienDongKho') && $user->canAccessUnit($dong->donVi);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, BienDongKho $dong): bool
    {
        return false;
    }

    public function delete(User $user, BienDongKho $dong): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, BienDongKho $dong): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, BienDongKho $dong): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, BienDongKho $dong): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
