<?php

namespace App\Modules\NoiDung\Concerns;

/**
 * Cach dang len trang web dung chung cho san pham va bai viet: cot trang_thai va dang_luc.
 * Hen gio = da_dang voi dang_luc o tuong lai, khong can tac vu dinh ky.
 */
trait DangLenWeb
{
    public const TRANG_THAI = ['ban_nhap' => 'Bản nháp', 'cho_duyet' => 'Chờ duyệt', 'da_dang' => 'Đã đăng'];

    protected static function bootDangLenWeb(): void
    {
        static::saving(function (self $banGhi): void {
            if ($banGhi->trang_thai === 'da_dang' && $banGhi->dang_luc === null) {
                $banGhi->dang_luc = now();
            }
        });
    }
}
