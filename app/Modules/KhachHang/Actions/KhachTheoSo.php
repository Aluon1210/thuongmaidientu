<?php

namespace App\Modules\KhachHang\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Tim hoac tao khach theo so dien thoai (the NM-08). So phai duoc noi goi chuan hoa va kiem tra truoc.
 */
class KhachTheoSo
{
    /**
     * @param  array<string, mixed>  $them  cot ghi them khi tao moi
     * @return bool co tao moi; so da co thi khong sua gi
     */
    public function tao(string $so, string $ten, array $them = []): bool
    {
        return DB::table('khach_hang')->insertOrIgnore([
            'so_dien_thoai' => $so,
            'ten' => $ten,
            ...$them,
            'created_at' => now(),
            'updated_at' => now(),
        ]) > 0;
    }

    public function timHoacTao(string $so, string $ten): int
    {
        $this->tao($so, $ten);

        return (int) DB::table('khach_hang')->where('so_dien_thoai', $so)->value('id');
    }
}
