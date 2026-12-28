<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Lien ket va anh bieu tuong xac nhan cua co quan quan ly (the WEB-02).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['xac_nhan_lien_ket', 'xac_nhan_anh'] as $ten) {
            if (! $this->migrator->exists('business.'.$ten)) {
                $this->migrator->add('business.'.$ten, null);
            }
        }
    }
};
