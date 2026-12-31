<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Qua nam moi cua trang Recap 2026: cong tac (mac dinh tat) va khoang gia goc duoc boc. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['qua_nam_moi' => false, 'qua_nam_moi_gia_tu' => 50_000, 'qua_nam_moi_gia_den' => 500_000] as $ten => $macDinh) {
            if (! $this->migrator->exists('business.'.$ten)) {
                $this->migrator->add('business.'.$ten, $macDinh);
            }
        }
    }
};
