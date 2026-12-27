<?php

namespace App\Modules\Kho\Support;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Settings\BusinessSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Du tru so luong can nhap cho mot cua hang (KHO-16). Chi doc; noi goi tu kiem quyen va pham vi.
 */
final class DuTruNhap
{
    /**
     * Mat hang dang ban can nhap them, so de xuat giam dan.
     *
     * @return array<int, array{ban_binh_quan: float, ton: int, dang_ve: int, de_xuat: int}> khoa la bien_the_id
     */
    public static function cho(int $cuaHang): array
    {
        $caiDat = app(BusinessSettings::class);
        $soNgay = max(1, $caiDat->so_ngay_tinh_binh_quan);
        $duBan = max(1, $caiDat->so_ngay_du_ban);
        $bayGio = CarbonImmutable::now()->utc();

        // Don tra hang co so luong am nen da duoc tru.
        $daBan = BaoCaoBanHang::banTheoBienThe(
            BaoCaoBanHang::donHoanThanhTrongKhoang($bayGio->subDays($soNgay), $bayGio->addSecond())->where('don_hang.don_vi_id', $cuaHang),
        )->pluck('da_ban', 'bien_the_id');

        $ton = DB::table('ton_kho')->where('don_vi_id', $cuaHang)->get(['bien_the_id', 'so_luong', 'ton_toi_thieu'])->keyBy('bien_the_id');

        // Phieu chuyen da gui (cho duyet hoac dang chuyen) va phieu nhap chua hoan thanh cua cua hang.
        $chuyen = self::tongTheoBienThe(DB::table('phieu_chuyen_kho as p')
            ->join('chi_tiet_phieu_chuyen_kho as d', 'd.phieu_chuyen_kho_id', '=', 'p.id')
            ->where('p.den_don_vi_id', $cuaHang)
            ->whereIn('p.trang_thai', ['cho_duyet', 'dang_chuyen']));
        $nhap = self::tongTheoBienThe(DB::table('phieu_nhap_hang as p')
            ->join('chi_tiet_phieu_nhap_hang as d', 'd.phieu_nhap_hang_id', '=', 'p.id')
            ->where('p.don_vi_id', $cuaHang)
            ->whereIn('p.trang_thai', ['ban_nhap', 'cho_duyet']));

        $dangBan = DB::table('bien_the')
            ->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('bien_the.dang_hoat_dong', true)
            ->where('san_pham.dang_hoat_dong', true)
            ->whereIn('bien_the.id', $daBan->keys()->merge($ton->keys())->unique()->values())
            ->orderBy('bien_the.ma_hang')
            ->pluck('bien_the.id');

        $ketQua = [];
        foreach ($dangBan as $id) {
            $ban = max(0, (int) ($daBan[$id] ?? 0));
            $con = (int) ($ton[$id]->so_luong ?? 0);
            $dangVe = ($chuyen[$id] ?? 0) + ($nhap[$id] ?? 0);
            // Nhan truoc chia sau de 28/28*14 ra dung 14, khong bi lam tron len 15.
            $can = max($ban * $duBan / $soNgay, (int) ($ton[$id]->ton_toi_thieu ?? 0)) - $con - $dangVe;
            $deXuat = (int) ceil($can);

            if ($deXuat >= 1) {
                $ketQua[(int) $id] = ['ban_binh_quan' => $ban / $soNgay, 'ton' => $con, 'dang_ve' => $dangVe, 'de_xuat' => $deXuat];
            }
        }

        // uasort giu thu tu ma hang khi bang so de xuat.
        uasort($ketQua, fn (array $a, array $b): int => $b['de_xuat'] <=> $a['de_xuat']);

        return $ketQua;
    }

    /** @return array<int, int> bien_the_id => tong so luong */
    private static function tongTheoBienThe(Builder $dong): array
    {
        return $dong->groupBy('d.bien_the_id')
            ->selectRaw('d.bien_the_id, sum(d.so_luong) as tong')
            ->pluck('tong', 'bien_the_id')
            ->map(fn (mixed $so): int => (int) $so)
            ->all();
    }
}
