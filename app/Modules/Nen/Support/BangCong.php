<?php

namespace App\Modules\Nen\Support;

use App\Modules\Nen\Models\ChamCong;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Activitylog\Models\Activity;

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

        return ['luot' => $luot, ...self::tong($luot)];
    }

    /**
     * Tong cong thang cua moi nguoi co phan cong o cua hang. Tinh moi luot cua nguoi do (ke ca o noi khac)
     * de khop bang chi tiet. Khong tu kiem quyen: noi goi truyen cua hang da kiem.
     *
     * @return array<int, array{so_ngay: int, so_phut: int, chua_tan: int, da_sua: int}> theo ma nhan vien
     */
    public static function cuaHang(int $donVi, string $thang): array
    {
        $nguoi = User::query()->whereHas('assignments', fn ($q) => $q->where('org_unit_id', $donVi))->pluck('id');
        $luot = ChamCong::query()->whereIn('nhan_vien_id', $nguoi)->whereBetween('vao_luc', self::khoang($thang))->get();
        $daSua = Activity::query()->where('event', 'sua_gio')->where('subject_type', (new ChamCong)->getMorphClass())
            ->whereIn('subject_id', $luot->modelKeys())->pluck('subject_id')->flip();
        $theoNguoi = $luot->groupBy('nhan_vien_id');

        return $nguoi->mapWithKeys(function (int $id) use ($theoNguoi, $daSua): array {
            $cua = $theoNguoi->get($id, new Collection);

            return [$id => [
                ...self::tong($cua),
                'chua_tan' => $cua->whereNull('ra_luc')->count(),
                'da_sua' => $cua->filter(fn (ChamCong $l): bool => $daSua->has($l->id))->count(),
            ]];
        })->all();
    }

    /**
     * @param  Collection<int, ChamCong>  $luot
     * @return array{so_ngay: int, so_phut: int}
     */
    private static function tong(Collection $luot): array
    {
        $daTan = $luot->whereNotNull('ra_luc');

        return [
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
