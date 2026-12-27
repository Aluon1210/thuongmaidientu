<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Phieu chi tien mat tren muc nay phai co nguoi duyet (the QUAY-17).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('business.phieu_chi_can_duyet')) {
            $this->migrator->add('business.phieu_chi_can_duyet', 1_000_000);
        }
    }
};
