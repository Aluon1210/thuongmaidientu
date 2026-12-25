<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Don truc tuyen cho xac nhan qua so phut nay thi nhac cua hang (the WEB-06).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        // Trang Cai dat tu tao dong nay neu chu bam Luu truoc khi tep nay chay.
        if (! $this->migrator->exists('business.phut_nhac_don_cho')) {
            $this->migrator->add('business.phut_nhac_don_cho', 60);
        }
    }
};
