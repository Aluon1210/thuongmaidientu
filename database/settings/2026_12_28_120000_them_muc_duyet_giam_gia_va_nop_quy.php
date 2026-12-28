<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Muc can quan ly duyet (chu quyet 28/12/2026): giam gia theo so tien va phieu nop ve cong ty.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['giam_gia_can_duyet' => 500_000, 'phieu_nop_can_duyet' => 10_000_000] as $ten => $macDinh) {
            if (! $this->migrator->exists('business.'.$ten)) {
                $this->migrator->add('business.'.$ten, $macDinh);
            }
        }
    }
};
