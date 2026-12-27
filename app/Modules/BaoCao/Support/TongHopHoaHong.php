<?php

namespace App\Modules\BaoCao\Support;

use App\Modules\BaoCao\Models\HoaHong;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Tong hoa hong theo nguoi ban va cua hang trong mot thang (gio Viet Nam, theo ghi_nhan_luc), dung
 * chung cho bang cua ke toan (BC-09) va so tam tinh (BC-10). Chi cong so da ghi, khong tinh lai.
 */
final class TongHopHoaHong
{
    private const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * Cot: id, nguoi_ban_id, don_vi_id, nhan_vien, cua_hang, doanh_so, tien_hoa_hong. Chua loc pham
     * vi: noi goi phai them whereIn('don_vi_id', ...) hoac where('nguoi_ban_id', ...).
     *
     * @param  string  $thang  dang Y-m
     * @return Builder<HoaHong>
     */
    public static function truyVan(string $thang): Builder
    {
        $tu = CarbonImmutable::createFromFormat('!Y-m', $thang, self::GIO);

        $gom = DB::table('hoa_hong as h')
            ->join('users', 'users.id', '=', 'h.nguoi_ban_id')
            ->join('org_units', 'org_units.id', '=', 'h.don_vi_id')
            ->where('h.ghi_nhan_luc', '>=', $tu->utc())
            ->where('h.ghi_nhan_luc', '<', $tu->addMonth()->utc())
            ->groupBy('h.nguoi_ban_id', 'h.don_vi_id', 'users.name', 'org_units.name')
            // id chi de bang va tep xuat co khoa rieng cho tung dong.
            ->selectRaw('min(h.id) as id, h.nguoi_ban_id, h.don_vi_id, users.name as nhan_vien, org_units.name as cua_hang')
            ->selectRaw('sum(h.co_so) as doanh_so, sum(h.so_tien) as tien_hoa_hong');

        return HoaHong::query()->fromSub($gom, 'hoa_hong');
    }

    /** Thang tu bo loc gui len; sai dang thi coi la thang nay. */
    public static function thangHopLe(mixed $thang): string
    {
        return is_string($thang) && preg_match('/^\d{4}-(0[1-9]|1[0-2])\z/', $thang)
            ? $thang
            : CarbonImmutable::now(self::GIO)->format('Y-m');
    }

    /** @return array<string, string> 24 thang gan nhat, moi nhat truoc */
    public static function cacThang(): array
    {
        $dau = CarbonImmutable::now(self::GIO)->startOfMonth();

        return collect(range(0, 23))->mapWithKeys(function (int $i) use ($dau): array {
            $thang = $dau->subMonths($i);

            return [$thang->format('Y-m') => 'Tháng '.$thang->format('m/Y')];
        })->all();
    }
}
