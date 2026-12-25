<?php

namespace App\Modules\BaoCao\Filament\Widgets;

use App\Models\BienThe;
use App\Modules\BaoCao\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * 10 bien the ban nhieu nhat trong ky, da tru hang tra (dong tra hang co so luong am).
 */
class HangBanChay extends TableWidget
{
    use ThuocTongQuan;

    private const KHOI = 'ban_chay';

    protected static ?int $sort = 3;

    public function getColumnSpan(): int|string|array
    {
        return self::viecTruoc() ? 'full' : 1;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Bán chạy')
            ->description('10 mặt hàng bán nhiều nhất trong kỳ. Tiền hàng chưa trừ giảm giá trên đơn.')
            ->query(fn (): Builder => $this->truyVan())
            ->paginated(false)
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa bán được hàng nào trong kỳ')
            ->columns([
                TextColumn::make('sanPham.ten')->label('Hàng')->description(fn (BienThe $record): string => $record->nhan())->wrap(),
                TextColumn::make('da_ban')->label('Đã bán')->alignEnd(),
                TextColumn::make('tien_hang')->label('Tiền hàng')->alignEnd()->formatStateUsing(fn (int|string $state): string => DonCuaKhach::tien($state)),
            ]);
    }

    /** @return Builder<BienThe> */
    private function truyVan(): Builder
    {
        $ban = BaoCaoBanHang::donHoanThanh($this->loc())
            ->whereIn('don_hang.don_vi_id', $this->donViTinhSo())
            ->join('chi_tiet_don_hang', 'chi_tiet_don_hang.don_hang_id', '=', 'don_hang.id')
            ->groupBy('chi_tiet_don_hang.bien_the_id')
            ->selectRaw('chi_tiet_don_hang.bien_the_id, sum(chi_tiet_don_hang.so_luong) as da_ban, sum(chi_tiet_don_hang.so_luong * chi_tiet_don_hang.don_gia) as tien_hang');

        return BienThe::query()
            ->joinSub($ban, 'ban', 'ban.bien_the_id', '=', 'bien_the.id')
            ->where('ban.da_ban', '>', 0)
            ->select(['bien_the.*', 'ban.da_ban', 'ban.tien_hang'])
            ->with('sanPham')
            ->orderByDesc('ban.da_ban')
            ->limit(10);
    }
}
