<?php

namespace App\Modules\KhachHang\Support;

use Illuminate\Support\Facades\Log;

/**
 * Gui tin nhan SMS.
 *
 * shortcut: chua co nha cung cap; may phat trien va kiem thu ghi vao nhat ky, moi truong khac coi la chua mo.
 * Khi chon nha cung cap thi noi vao gui() va sua sanSang().
 */
final class TinNhan
{
    public static function sanSang(): bool
    {
        return app()->environment('local', 'testing');
    }

    public static function gui(string $soDienThoai, string $noiDung): void
    {
        abort_unless(self::sanSang(), 503);

        Log::info("Tin nhan toi {$soDienThoai}: {$noiDung}");
    }
}
