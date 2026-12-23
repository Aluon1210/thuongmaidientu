<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\XepHangCuaHang;
use App\Filament\Resources\DonHang\DonHangResource;
use App\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Models\DonHang;
use App\Models\TonKho;
use App\Support\BaoCaoBanHang;
use App\Support\DonCuaKhach;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Hang o so lieu dau trang. Doanh thu, lai gop, so don theo ky; ton kho va don cho la hien tai.
 */
class SoLieuTongQuan extends StatsOverviewWidget
{
    use ThuocTongQuan;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $don = BaoCaoBanHang::donHoanThanh($this->loc())->whereIn('don_hang.don_vi_id', $this->donViTinhSo());

        $doanhThu = (int) $don->clone()->sum('tong_tien');
        $soDon = $don->clone()->whereNull('don_goc_id')->count();
        $giaVon = (int) $don->clone()
            ->join('chi_tiet_don_hang', 'chi_tiet_don_hang.don_hang_id', '=', 'don_hang.id')
            ->selectRaw('coalesce(sum(chi_tiet_don_hang.so_luong * chi_tiet_don_hang.gia_von), 0) as gia_von')
            ->value('gia_von');
        $tonKho = (int) TonKho::query()->whereIn('don_vi_id', $this->donViTinhSo())
            ->selectRaw('coalesce(sum(so_luong * gia_von_binh_quan), 0) as gia_tri')
            ->value('gia_tri');
        $trucTuyen = DonHang::query()->where('kenh', 'truc_tuyen')->whereIn('don_vi_id', $this->donViTinhSo())
            ->whereIn('trang_thai', ['cho_xac_nhan', 'dang_giao'])
            ->selectRaw('trang_thai, count(*) as so_don')
            ->groupBy('trang_thai')
            ->pluck('so_don', 'trang_thai');

        $moDon = fn (string $the): ?string => DonHangResource::canViewAny() ? DonHangResource::getUrl('index', ['tab' => $the]) : null;
        $cho = (int) ($trucTuyen['cho_xac_nhan'] ?? 0);

        return [
            Stat::make('Doanh thu', DonCuaKhach::tien($doanhThu))
                ->description('Đơn hoàn thành trong kỳ, đã trừ hàng trả')
                ->url(XepHangCuaHang::canAccess() ? XepHangCuaHang::getUrl() : null),
            Stat::make('Lãi gộp', DonCuaKhach::tien($doanhThu - $giaVon))
                ->description('Doanh thu trừ giá vốn, chưa tách thuế GTGT'),
            Stat::make('Đơn bán', number_format($soDon, 0, ',', '.'))
                ->description('Hoàn thành trong kỳ'),
            Stat::make('Đơn chờ xác nhận', number_format($cho, 0, ',', '.'))
                ->description('Đơn trực tuyến, hiện tại')
                ->color($cho > 0 ? 'warning' : 'gray')
                ->url($moDon('cho')),
            Stat::make('Đơn đang giao', number_format((int) ($trucTuyen['dang_giao'] ?? 0), 0, ',', '.'))
                ->description('Đơn trực tuyến, hiện tại')
                ->url($moDon('dang')),
            Stat::make('Giá trị tồn kho', DonCuaKhach::tien($tonKho))
                ->description('Theo giá vốn bình quân, hiện tại'),
        ];
    }
}
