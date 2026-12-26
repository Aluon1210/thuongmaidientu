<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Cac moc diem gui thu tri an, cach nhau dau phay. Trong la khong gui.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('business.moc_diem_tri_an')) {
            $this->migrator->add('business.moc_diem_tri_an', '1000, 5000, 10000');
        }
    }
};
