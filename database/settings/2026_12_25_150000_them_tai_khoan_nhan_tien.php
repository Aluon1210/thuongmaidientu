<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Tai khoan cong ty nhan tien chuyen khoan (the QUAY-15). De trong, chu tu nhap o trang Cai dat.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['nhan_tien_ngan_hang', 'nhan_tien_so_tai_khoan', 'nhan_tien_chu_tai_khoan'] as $ten) {
            // Trang Cai dat tu tao dong nay neu chu bam Luu truoc khi tep nay chay.
            if (! $this->migrator->exists("business.{$ten}")) {
                $this->migrator->add("business.{$ten}", null);
            }
        }
    }
};
