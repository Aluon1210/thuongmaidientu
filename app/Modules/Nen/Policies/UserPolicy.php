<?php

namespace App\Modules\Nen\Policies;

use App\Modules\Nen\Models\StaffAssignment;
use App\Modules\Nen\Models\User;

/**
 * Quan ly tai khoan nhan vien. Viet tay, KHONG de Shield sinh lai:
 * ngoai quyen con kiem tra pham vi va chong tu nang quyen.
 * Neu chay shield:generate, nho them --ignore-existing-policies.
 * (OrgScopeTest::test_policies_keep_scope_and_rank_rules se bao loi neu file nay bi ghi de.)
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:User');
    }

    public function view(User $user, User $staff): bool
    {
        return $user->can('View:User')
            && $staff->assignments->contains(fn (StaffAssignment $assignment): bool => $user->canAccessUnit($assignment->orgUnit));
    }

    public function create(User $user): bool
    {
        return $user->can('Create:User');
    }

    public function update(User $user, User $staff): bool
    {
        return $user->can('Update:User') && $user->canManageStaff($staff);
    }

    public function delete(User $user, User $staff): bool
    {
        return $user->can('Delete:User') && $user->canManageStaff($staff);
    }
}
