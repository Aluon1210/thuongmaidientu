<?php

// Mot "nguoi bam nut" chay o tien trinh rieng cho ChiTieuThangCungLucTest: dat-chi-tieu <don vi> <nguoi> <so tien>.

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! str_ends_with((string) DB::connection()->getDatabaseName(), '_kiem_thu')) {
    exit('loi: khong phai co so du lieu kiem thu');
}

[, $donViId, $nguoiId, $soTien] = $argv;
$nguoi = User::query()->findOrFail($nguoiId)->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
echo "san-sang\n";

try {
    BaoCaoBanHang::datChiTieuCuaHang($nguoi, OrgUnit::query()->findOrFail($donViId), CarbonImmutable::parse('2026-12-01', 'Asia/Ho_Chi_Minh'), (int) $soTien);
    echo 'xong';
} catch (Throwable $loi) {
    echo 'loi: '.$loi->getMessage();
}
