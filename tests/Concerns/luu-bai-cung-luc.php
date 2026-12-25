<?php

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\LuuBaiViet;
use App\Modules\NoiDung\Models\BaiViet;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! str_ends_with(DB::connection()->getDatabaseName(), '_kiem_thu')) {
    exit('sai-co-so-du-lieu');
}
$nguoi = User::query()->where('email', 'chu@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'DN')->sole());
echo "san-sang\n";
try {
    app(LuuBaiViet::class)->handle(BaiViet::query()->findOrFail($argv[1]), [
        'tieu_de' => 'Bài cạnh tranh '.$argv[1], 'duong_dan' => 'dia-chi-cung-chon',
        'loai' => 'bai_viet', 'trang_thai' => 'ban_nhap',
        'seo' => ['title' => 'SEO cạnh tranh'],
    ], $nguoi);
    echo 'xong';
} catch (ValidationException) {
    echo 'tu-choi';
}
