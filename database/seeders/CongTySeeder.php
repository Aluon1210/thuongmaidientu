<?php

namespace Database\Seeders;

use App\Modules\Nen\Actions\NapCayDonVi;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Nap cay to chuc that tren may chu that (VH-03):
 *   php artisan db:seed --class=CongTySeeder --force
 *
 * Du lieu that dat o storage/app/cong-ty.csv (Git bo qua vi kho ma cong khai).
 * Mau cot: database/seeders/du-lieu/cong-ty-mau.csv.
 */
class CongTySeeder extends Seeder
{
    public function run(NapCayDonVi $nap, ?string $tep = null): void
    {
        if (! app()->environment(['production', 'testing'])) {
            throw new RuntimeException('Chỉ nạp dữ liệu công ty trên máy chủ thật (APP_ENV=production). Máy phát triển dùng DemoOrgSeeder.');
        }

        $tep ??= storage_path('app/cong-ty.csv');

        // Thieu tep thi bo qua de migrate --seed khong hong; tuyet doi khong lay tep mau thay.
        if (! is_file($tep)) {
            $this->command?->warn("Chưa có {$tep}: chưa nạp công ty và cửa hàng.");

            return;
        }

        $soDonVi = $nap($tep);

        $this->command?->info($soDonVi === 0 ? 'Cây tổ chức đã có đơn vị, giữ nguyên.' : "Đã nạp {$soDonVi} đơn vị.");
    }
}
