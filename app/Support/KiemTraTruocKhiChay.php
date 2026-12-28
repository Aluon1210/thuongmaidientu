<?php

namespace App\Support;

use App\Modules\HoaDonVanHanh\Support\BaoNguoiTruc;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/** May chu da du dieu kien chay that chua (the VH-01). Chi doc, khong sua gi. */
class KiemTraTruocKhiChay
{
    public const PHP_TOI_THIEU = '8.4.1';

    /** @return list<string> cac loi; rong la dat */
    public static function loi(string $php = PHP_VERSION): array
    {
        $loi = [];

        if (config('app.env') !== 'production') {
            $loi[] = 'APP_ENV đang là "'.config('app.env').'", phải là production.';
        }
        if (config('app.debug')) {
            $loi[] = 'APP_DEBUG đang bật, trang lỗi sẽ lộ mã và cấu hình.';
        }
        if (blank(config('app.key'))) {
            $loi[] = 'Thiếu APP_KEY.';
        }
        if (! str_starts_with((string) config('app.url'), 'https://')) {
            $loi[] = 'APP_URL phải bắt đầu bằng https://.';
        }
        if (version_compare($php, self::PHP_TOI_THIEU, '<')) {
            $loi[] = "PHP {$php} thấp hơn ".self::PHP_TOI_THIEU.'.';
        }

        if (config('app.env') === 'production' && config('services.hoa_don_dien_tu.driver') === 'gia_lap') {
            $loi[] = 'HOA_DON_DIEN_TU_DRIVER đang là "gia_lap", hóa đơn điện tử phải dùng bản thật.';
        }

        // Cac trinh dieu khien nay khong can queue:work: viec chay ngay trong yeu cau hoac bi bo.
        $hangDoi = config('queue.connections.'.config('queue.default').'.driver');
        if (in_array($hangDoi, [null, 'sync', 'null', 'deferred', 'background'], true)) {
            $loi[] = 'Hàng đợi đang là "'.($hangDoi ?? 'chưa cấu hình').'", phải dùng redis và chạy queue:work.';
        }

        foreach (['cơ sở dữ liệu' => fn () => DB::connection()->getPdo(), 'Redis' => fn () => Redis::connection()->ping()] as $ten => $thu) {
            try {
                $thu();
            } catch (Throwable $e) {
                $loi[] = "Không kết nối được {$ten}: ".BaoNguoiTruc::che($e->getMessage());
            }
        }

        $thuMuc = [app()->bootstrapPath('cache'), ...array_map(storage_path(...), [
            'app/private', 'app/public', 'framework/cache', 'framework/sessions', 'framework/views', 'logs',
        ])];
        foreach ($thuMuc as $duong) {
            if (! is_dir($duong) || ! is_writable($duong)) {
                $loi[] = "Thư mục không có hoặc không ghi được: {$duong}";
            }
        }

        return $loi;
    }
}
