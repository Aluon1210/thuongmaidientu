<?php

namespace App\Modules\Nen\Policies;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;

/**
 * Viet tay, KHONG de Shield sinh lai: ngoai quyen con kiem tra pham vi don vi.
 * Neu chay shield:generate, nho them --ignore-existing-policies.
 * (OrgScopeTest::test_policies_keep_scope_and_rank_rules se bao loi neu file nay bi ghi de.)
 */
class OrgUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:OrgUnit');
    }

    public function view(User $user, OrgUnit $unit): bool
    {
        return $user->can('View:OrgUnit') && $user->canAccessUnit($unit);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:OrgUnit') && ! $this->worksAtProvince($user);
    }

    public function update(User $user, OrgUnit $unit): bool
    {
        // Don vi nuoc chi chu sua, xoa (chu vuot qua moi policy).
        return $user->can('Update:OrgUnit') && $unit->type !== OrgUnitType::Country && $user->canAccessUnit($unit);
    }

    /**
     * Bat nhan don web la viec cua cap tren: chu, hoac nguoi dang lam o don vi phia tren cua hang (ke ca quan ly tinh).
     * $unit null: dang tao moi, quyen tao da kiem.
     */
    public function batNhanDonWeb(User $user, ?OrgUnit $unit): bool
    {
        return $unit === null || ($this->update($user, $unit) && ($user->isOwner() || ! $unit->is($user->activeUnit())));
    }

    public function delete(User $user, OrgUnit $unit): bool
    {
        return $user->can('Delete:OrgUnit')
            && $unit->type !== OrgUnitType::Country
            && $user->canAccessUnit($unit)
            && ! $unit->is($user->activeUnit())
            && ! $this->worksAtProvince($user)
            && $unit->canBeDeleted();
    }

    /** Quan ly tinh khong tao, chuyen hay xoa don vi: cua hang thuoc cay cua chuoi. */
    private function worksAtProvince(User $user): bool
    {
        return $user->activeUnit()?->type === OrgUnitType::Province;
    }
}
