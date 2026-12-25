<?php

namespace App\Modules\KhachHang\Policies;

use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;

/**
 * Du lieu ca nhan cua khach: can quyen VA khach da co don trong pham vi. Khong tao tay.
 * Viet tay, khong de Shield sinh lai. Ham phai co du: Filament cho phep neu quy tac thieu ham.
 * Chu doanh nghiep vuot qua quy tac nay, nen dieu kien chan xoa va luat so dien thoai nam o mo hinh.
 */
class KhachHangPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:KhachHang');
    }

    public function view(User $user, KhachHang $khach): bool
    {
        return $user->can('View:KhachHang') && $this->trongPhamVi($user, $khach);
    }

    public function update(User $user, KhachHang $khach): bool
    {
        return $user->can('Update:KhachHang') && $this->trongPhamVi($user, $khach);
    }

    public function delete(User $user, KhachHang $khach): bool
    {
        return $user->can('Delete:KhachHang') && $this->trongPhamVi($user, $khach);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, KhachHang $khach): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, KhachHang $khach): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, KhachHang $khach): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    private function trongPhamVi(User $user, KhachHang $khach): bool
    {
        return KhachHang::query()->trongPhamVi($user)->whereKey($khach->id)->exists();
    }
}
