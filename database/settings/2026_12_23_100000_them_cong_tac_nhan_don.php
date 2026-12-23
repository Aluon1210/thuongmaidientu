<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Cong tac nhan don tren trang web (the WEB-01). Mac dinh tat de may chu that khong nhan don khi chu chua bat.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('business.nhan_don_truc_tuyen', false);
    }
};
