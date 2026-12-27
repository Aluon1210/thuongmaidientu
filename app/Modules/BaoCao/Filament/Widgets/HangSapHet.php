<?php

namespace App\Modules\BaoCao\Filament\Widgets;

use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Models\TonKho;
use App\Modules\BaoCao\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
        // Quan ly khu vuc thay hang con o noi khac va chuyen ngay tu day.
        $khuVuc = self::duocXem('so_sanh_cua_hang');

        return $table
            ->heading('Hết và sắp hết hàng')
            ->description('Hiện tại, không theo kỳ. Hàng ngừng bán không tính.')
            ->query(fn (): Builder => TonKho::query()
                ->whereIn('don_vi_id', $this->donViTinhSo())
                ->whereColumn('so_luong', '<=', 'ton_toi_thieu')
                ->whereHas('bienThe', fn (Builder $q) => $q->where('dang_hoat_dong', true)
                    ->whereHas('sanPham', fn (Builder $q) => $q->where('dang_hoat_dong', true)))
                ->with(['bienThe.sanPham', 'donVi'])
                ->when($khuVuc, fn (Builder $q): Builder => $q->addSelect(['noi_khac_con' => $this->noiKhacCon()])))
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
                TextColumn::make('noi_khac_con')->label('Nơi khác còn')->alignEnd()->visible($khuVuc),
            ])
            ->recordActions([
                Action::make('chuyen')
                    ->label('Chuyển hàng tới')
                    ->icon(Heroicon::OutlinedTruck)
                    ->visible($khuVuc && PhieuChuyenKhoResource::canCreate())
                    ->url(fn (TonKho $record): string => PhieuChuyenKhoResource::getUrl('create', [
                        'den' => $record->don_vi_id,
                        'hang' => $record->bien_the_id,
                        'so' => max(1, $record->ton_toi_thieu - $record->so_luong),
                    ])),
            ]);
    }

    /** Tong con o cac don vi khac trong pham vi nguoi xem, cung mat hang. */
    private function noiKhacCon(): QueryBuilder
    {
        /** @var User $user */
        $user = Auth::user();

        return DB::table('ton_kho as tk')
            ->selectRaw('coalesce(sum(tk.so_luong), 0)')
            ->whereColumn('tk.bien_the_id', 'ton_kho.bien_the_id')
            ->whereColumn('tk.don_vi_id', '<>', 'ton_kho.don_vi_id')
            ->where('tk.so_luong', '>', 0)
            ->whereIn('tk.don_vi_id', OrgUnit::queryVisibleTo($user)->select('org_units.id'));
    }
}
