<?php

namespace App\Modules\Nen\Support;

use App\Modules\Nen\Models\ChamCong;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Bang cong mot thang cua mot nguoi. Luot qua nua dem tinh vao ngay cua gio vao, theo gio Viet Nam.
 * Khong tu kiem quyen: noi goi truyen nguoi da kiem.
 */
class BangCong
{
    public const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * @return array{luot: Collection<int, ChamCong>, so_ngay: int, so_phut: int} tong khong gom luot chua tan
     */
    public static function thang(int $nhanVien, string $thang): array
    {
        $luot = ChamCong::query()->with('donVi')->where('nhan_vien_id', $nhanVien)
            ->whereBetween('vao_luc', self::khoang($thang))->orderBy('vao_luc')->get();
        $daTan = $luot->whereNotNull('ra_luc');

        return [
            'luot' => $luot,
            'so_ngay' => $daTan->unique(fn (ChamCong $l): string => self::luc($l->vao_luc, 'Y-m-d'))->count(),
            'so_phut' => (int) $daTan->sum(fn (ChamCong $l): int => (int) $l->soPhut()),
        ];
    }

    /** @return array{CarbonImmutable, CarbonImmutable} giay dau va giay cuoi cua thang, gio quoc te */
    public static function khoang(string $thang): array
    {
        $dau = CarbonImmutable::createFromFormat('!Y-m', self::chuanThang($thang), self::GIO);

        return [$dau->utc(), $dau->endOfMonth()->startOfSecond()->utc()];
    }

    /** Thang tren duong dan do nguoi dung go: sai dang thi ve thang nay. */
    public static function chuanThang(string $thang): string
    {
        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $thang) ? $thang : now(self::GIO)->format('Y-m');
    }

    public static function luc(CarbonInterface $luc, string $dang): string
    {
        return $luc->copy()->setTimezone(self::GIO)->format($dang);
    }

    public static function gio(int $phut): string
    {
        return intdiv($phut, 60).' giờ'.($phut % 60 ? ' '.($phut % 60).' phút' : '');
    }
}
