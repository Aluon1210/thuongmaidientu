<?php

namespace App\Modules\Nen\Models;

use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Vai tro (Quan ly, Thu ngan... hoac vai tro chu doanh nghiep tu tao).
 *
 * Vai tro luon dung chung toan he thong; viec "lam o dau" nam o bang model_has_roles
 * (moi dong la mot phan cong: nguoi + vai tro + don vi).
 * Khi bat teams, spatie mac dinh gan vai tro moi vao don vi dang chon, nen o day ep ve NULL.
 *
 * @property int $id
 * @property string $name
 */
class Role extends SpatieRole
{
    public const OWNER = 'super_admin';

    protected static function booted(): void
    {
        static::saving(function (Role $role): void {
            $role->setAttribute(config('permission.column_names.team_foreign_key'), null);
        });
    }

    /**
     * Xoa vai tro thi spatie go luon moi phan cong dung no, nhan vien mat quyen ma khong ai biet.
     * Chan truoc moi su kien (su kien "deleting" cua spatie chay truoc va da go xong phan cong),
     * va chan o model vi chu doanh nghiep vuot qua moi policy. Tra ve false: Filament bao "khong xoa duoc".
     */
    public function delete(): ?bool
    {
        if ($this->isOwner() || StaffAssignment::query()->where('role_id', $this->getKey())->exists()) {
            return false;
        }

        return parent::delete();
    }

    public function isOwner(): bool
    {
        return $this->name === self::OWNER;
    }

    public function label(): string
    {
        return $this->isOwner() ? 'Chủ doanh nghiệp' : $this->name;
    }
}
