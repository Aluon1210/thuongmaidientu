<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Gia tri ban dau cua trang Cai dat. Nguong duyet va quy tac tich diem da thong nhat voi chu;
 * muc chi tieu cua cac hang la gia tri tam, chu chinh lai trong /admin.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('business.discount_approval_percent', 20);
        $this->migrator->add('business.purchase_approval_amount', 20_000_000);
        $this->migrator->add('business.loyalty_amount_per_point', 10_000);
        $this->migrator->add('business.loyalty_point_value', 100);
        $this->migrator->add('business.tier_silver_spend', 5_000_000);
        $this->migrator->add('business.tier_gold_spend', 20_000_000);
        $this->migrator->add('business.tier_diamond_spend', 50_000_000);
        $this->migrator->add('business.so_dien_thoai_ho_tro', null);
    }
};
