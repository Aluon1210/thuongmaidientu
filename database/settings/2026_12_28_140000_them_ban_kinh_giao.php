<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Ban kinh giao don truc tuyen (km), truoc day co dinh 100 trong ma.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('business.ban_kinh_giao_km')) {
            $this->migrator->add('business.ban_kinh_giao_km', 100);
        }
    }
};
