<?php

namespace App\Modules\Nen\Policies;

use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;

/**
 * Chi chu doanh nghiep quan ly vai tro. Chu vuot qua policy (super_admin cua Shield),
 * nen moi ham o day tra ve false cho nguoi khac.
 *
 * Khong dua vao quyen "Update:Role"...: ai co quyen do se tu them quyen vao vai tro cua minh,
 * vuot qua luat chong tu nang quyen (User::canAssign). Ham phai co du: Filament cho phep
 * neu policy thieu ham. Khong de Shield sinh lai file nay (--ignore-existing-policies).
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Role $role): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Role $role): bool
    {
        return false;
    }

    public function delete(User $user, Role $role): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Role $role): bool
    {
        return false;
    }

    public function forceDelete(User $user, Role $role): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, Role $role): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
