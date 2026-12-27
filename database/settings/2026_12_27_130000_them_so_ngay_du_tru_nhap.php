<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Hai so cua trang du tru nhap hang (the KHO-16).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['so_ngay_tinh_binh_quan' => 28, 'so_ngay_du_ban' => 14] as $ten => $macDinh) {
            if (! $this->migrator->exists('business.'.$ten)) {
                $this->migrator->add('business.'.$ten, $macDinh);
            }
        }
    }
};
