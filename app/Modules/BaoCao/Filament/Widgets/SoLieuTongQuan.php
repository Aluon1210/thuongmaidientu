<?php

namespace App\Modules\BaoCao\Filament\Widgets;

use App\Filament\Pages\PhieuChoDuyet;
use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\BaoCao\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Support\ChoDuyet;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Hang o so lieu dau trang. Doanh thu, lai gop, so don theo ky; ton kho va don cho la hien tai.
 */
class SoLieuTongQuan extends StatsOverviewWidget
{
    use ThuocTongQuan;

    public static function canView(): bool
    {
        return array_any(['doanh_thu', 'don_ban', 'don_cho', 'cho_duyet', 'gia_tri_ton'], self::duocXem(...));
    }

    protected static ?int $sort = 1;

    // Bay o thi Filament tu chuyen sang 4 cot, so tien ti dong tran khoi o.
    protected int|array|null $columns = ['@xl' => 3, '!@lg' => 3];

    protected function getStats(): array
    {
        // Moi khoi tu truy van: khoi khong duoc xem thi khong tinh, khong gui ve.
        $ban = [
            ...(self::duocXem('doanh_thu') ? $this->oDoanhThu() : []),
            ...(self::duocXem('don_ban') ? [$this->oDonBan()] : []),
        ];
        $cho = [
            ...(self::duocXem('don_cho') ? $this->oDonCho() : []),
            ...(self::duocXem('cho_duyet') ? [$this->oChoDuyet()] : []),
        ];

        return [
            ...(self::viecTruoc() ? [...$cho, ...$ban] : [...$ban, ...$cho]),
            ...(self::duocXem('gia_tri_ton') ? [$this->oGiaTriTon()] : []),
        ];
    }

    private function donTrongKy(): Builder
    {
        return BaoCaoBanHang::donHoanThanh($this->loc())->whereIn('don_hang.don_vi_id', $this->donViTinhSo());
    }

    /** @return list<Stat> */
    private function oDoanhThu(): array
    {
        $doanhThu = (int) $this->donTrongKy()->sum('tong_tien');

        $moTaDoanhThu = 'Đơn hoàn thành trong kỳ, đã trừ hàng trả';
        $kyTruoc = (int) BaoCaoBanHang::donHoanThanhKyTruoc($this->loc())->whereIn('don_hang.don_vi_id', $this->donViTinhSo())->sum('tong_tien');
        // Ky truoc bang 0 (chua ban, hoac vua mo cua hang) thi khong co gi de so sanh %.
        if ($kyTruoc !== 0) {
            $phanTram = (int) round(($doanhThu - $kyTruoc) / abs($kyTruoc) * 100);
            $moTaDoanhThu .= sprintf(' · %s%d%% so kỳ trước', $phanTram >= 0 ? '+' : '', $phanTram);
        }

        return [
            Stat::make('Doanh thu', TienIch::tien($doanhThu, $this->tienTe()))
                ->description($moTaDoanhThu)
                ->url(XepHangCuaHang::canAccess() ? XepHangCuaHang::getUrl() : null),
            ...(self::xemGiaVon() ? [$this->oLaiGop()] : []),
        ];
    }

    private function oLaiGop(): Stat
    {
        $giaVon = (int) $this->donTrongKy()
            ->join('chi_tiet_don_hang', 'chi_tiet_don_hang.don_hang_id', '=', 'don_hang.id')
            ->selectRaw('coalesce(sum(chi_tiet_don_hang.so_luong * chi_tiet_don_hang.gia_von), 0) as gia_von')
            ->value('gia_von');

        return Stat::make('Lãi gộp', TienIch::tien(BaoCaoBanHang::doanhThuTruocThue($this->donTrongKy()) - $giaVon, $this->tienTe()))
            ->description('Doanh thu đã tách thuế GTGT, trừ giá vốn');
    }

    private static function xemGiaVon(): bool
    {
        return Auth::user()?->can('Xem:GiaVon') === true;
    }

    private function oDonBan(): Stat
    {
        return Stat::make('Đơn bán', number_format($this->donTrongKy()->whereNull('don_goc_id')->count(), 0, ',', '.'))
            ->description('Hoàn thành trong kỳ');
    }

    /** @return list<Stat> */
    private function oDonCho(): array
    {
        $trucTuyen = DonHang::query()->where('kenh', 'truc_tuyen')->whereIn('don_vi_id', $this->donViTinhSo())
            ->whereIn('trang_thai', ['cho_xac_nhan', 'dang_giao'])
            ->selectRaw('trang_thai, count(*) as so_don')
            ->groupBy('trang_thai')
            ->pluck('so_don', 'trang_thai');
        $moDon = fn (string $the): ?string => DonHangResource::canViewAny() ? DonHangResource::getUrl('index', ['tab' => $the]) : null;
        $cho = (int) ($trucTuyen['cho_xac_nhan'] ?? 0);

        return [
            Stat::make('Đơn chờ xác nhận', number_format($cho, 0, ',', '.'))
                ->description('Đơn trực tuyến, hiện tại')
                ->color($cho > 0 ? 'warning' : 'gray')
                ->url($moDon('cho')),
            Stat::make('Đơn đang giao', number_format((int) ($trucTuyen['dang_giao'] ?? 0), 0, ',', '.'))
                ->description('Đơn trực tuyến, hiện tại')
                ->url($moDon('dang')),
        ];
    }

    /** Khong theo bo loc cua trang: phai bang so dong o trang Cho duyet, trang do khong co bo loc nay. */
    private function oChoDuyet(): Stat
    {
        /** @var User $user */
        $user = Auth::user();
        $so = ChoDuyet::dem($user);

        return Stat::make('Chờ duyệt', number_format($so, 0, ',', '.'))
            ->description('Phiếu nhập, chuyển kho, kiểm kê; mọi nơi trong phạm vi, hiện tại')
            ->color($so > 0 ? 'warning' : 'gray')
            ->url(PhieuChoDuyet::getUrl());
    }

    private function oGiaTriTon(): Stat
    {
        if (! self::xemGiaVon()) {
            return Stat::make('Giá trị tồn kho', TienIch::tien(BaoCaoBanHang::giaTriTon($this->donViTinhSo(), kemGiaVon: false)['gia_ban'], $this->tienTe()))
                ->description('Theo giá bán, hiện tại');
        }

        $ton = BaoCaoBanHang::giaTriTon($this->donViTinhSo());

        return Stat::make('Giá trị tồn kho', TienIch::tien($ton['gia_von'], $this->tienTe()))
            ->description('Theo giá vốn bình quân, hiện tại · Theo giá bán: '.TienIch::tien($ton['gia_ban'], $this->tienTe()));
    }
}
