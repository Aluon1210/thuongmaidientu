<?php

namespace App\Modules\BaoCao\Filament\Widgets;

use App\Models\TonKho;
use App\Modules\BaoCao\Filament\Widgets\Concerns\ThuocTongQuan;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Hang het hoac con khong qua muc toi thieu, hien tai. Muc toi thieu 0 nghia la chi bao khi het.
 */
class HangSapHet extends TableWidget
{
    use ThuocTongQuan;

    private const KHOI = 'hang_sap_het';

    protected static ?int $sort = 5;

    /** Quan ly: viec phai lam dung truoc "Ban chay". */
    public static function getSort(): int
    {
        return self::viecTruoc() ? 2 : 4;
    }

    /** Khong di cap voi "Ban chay" (quan ly, thu kho) thi rong ca hang. */
    public function getColumnSpan(): int|string|array
    {
        return self::viecTruoc() || ! self::duocXem('ban_chay') ? 'full' : 1;
    }

    /** Dang o trang 2 ma loc hep lai thi trang 2 co the khong con. */
    public function updatedPageFilters(): void
    {
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Hết và sắp hết hàng')
            ->description('Hiện tại, không theo kỳ. Hàng ngừng bán không tính.')
            ->query(fn (): Builder => TonKho::query()
                ->whereIn('don_vi_id', $this->donViTinhSo())
                ->whereColumn('so_luong', '<=', 'ton_toi_thieu')
                ->whereHas('bienThe', fn (Builder $q) => $q->where('dang_hoat_dong', true)
                    ->whereHas('sanPham', fn (Builder $q) => $q->where('dang_hoat_dong', true)))
                ->with(['bienThe.sanPham', 'donVi']))
            ->defaultSort('so_luong')
            ->paginated([10])
            ->stackedOnMobile()
            ->emptyStateHeading('Không có hàng nào hết hoặc sắp hết')
            ->columns([
                TextColumn::make('bienThe.sanPham.ten')->label('Hàng')->description(fn (TonKho $record): string => $record->bienThe->nhan())->wrap(),
                TextColumn::make('donVi.name')->label('Đơn vị')->wrap(),
                TextColumn::make('so_luong')->label('Còn / tối thiểu')->alignEnd()->formatStateUsing(fn (TonKho $record): string => $record->so_luong.' / '.$record->ton_toi_thieu),
                TextColumn::make('tinh_trang')
                    ->label('Tình trạng')
                    ->badge()
                    ->state(fn (TonKho $record): string => $record->so_luong <= 0 ? 'Hết hàng' : 'Sắp hết')
                    ->color(fn (string $state): string => $state === 'Hết hàng' ? 'danger' : 'warning'),
            ]);
    }
}
