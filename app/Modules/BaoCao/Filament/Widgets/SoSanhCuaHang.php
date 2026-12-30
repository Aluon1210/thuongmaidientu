<?php

namespace App\Modules\BaoCao\Filament\Widgets;

use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\BaoCao\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Support\TienIch;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * So sanh cac cua hang cho quan ly khu vuc: doanh thu, so don, gia tri moi don, so voi ky truoc, don dang cho.
 */
class SoSanhCuaHang extends TableWidget
{
    use ThuocTongQuan;

    private const KHOI = 'so_sanh_cua_hang';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('So sánh cửa hàng')
            ->description('Doanh thu và số đơn hoàn thành trong kỳ, đã trừ hàng trả. Đơn chờ xác nhận là hiện tại.')
            ->query(fn (): Builder => $this->truyVan())
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('doanh_thu')->orderBy('code'))
            // shortcut: khong phan trang vi moi khu vuc chi co vai chuc cua hang; nhieu hon thi phan trang.
            ->paginated(false)
            ->stackedOnMobile()
            ->emptyStateHeading('Không có cửa hàng nào trong đơn vị đã chọn')
            ->columns([
                TextColumn::make('hang')->label('Hạng')->rowIndex(),
                TextColumn::make('name')->label('Cửa hàng')->description(fn (OrgUnit $record): string => $record->code)->wrap(),
                TextColumn::make('doanh_thu')->label('Doanh thu')->alignEnd()->formatStateUsing(fn (int|string $state): string => TienIch::tien($state, $this->tienTe())),
                TextColumn::make('so_ky_truoc')
                    ->label('So kỳ trước')
                    ->alignEnd()
                    ->state(fn (OrgUnit $record): ?int => self::phanTram((int) $record->getAttribute('doanh_thu'), (int) $record->getAttribute('doanh_thu_truoc')))
                    ->formatStateUsing(fn (int $state): string => sprintf('%s%d%%', $state >= 0 ? '+' : '', $state))
                    ->color(fn (int $state): string => $state >= 0 ? 'success' : 'danger')
                    ->placeholder('—'),
                TextColumn::make('so_don')->label('Số đơn')->alignEnd(),
                TextColumn::make('moi_don')
                    ->label('Trung bình mỗi đơn')
                    ->alignEnd()
                    ->state(fn (OrgUnit $record): ?string => (int) $record->getAttribute('so_don') === 0
                        ? null
                        : TienIch::tien(intdiv((int) $record->getAttribute('doanh_thu'), (int) $record->getAttribute('so_don')), $this->tienTe()))
                    ->placeholder('—'),
                TextColumn::make('don_cho')->label('Đơn chờ xác nhận')->alignEnd()
                    ->color(fn (int|string $state): string => (int) $state > 0 ? 'warning' : 'gray'),
            ]);
    }

    /** Ky truoc bang 0 (chua ban, cua hang moi mo) thi khong co gi de so. */
    private static function phanTram(int $kyNay, int $kyTruoc): ?int
    {
        return $kyTruoc === 0 ? null : (int) round(($kyNay - $kyTruoc) / abs($kyTruoc) * 100);
    }

    /** @return Builder<OrgUnit> */
    private function truyVan(): Builder
    {
        $query = OrgUnit::query()->whereIn('org_units.id', $this->donViTinhSo())->where('org_units.type', OrgUnitType::Store->value);

        return XepHangCuaHang::congDon($query, $this->loc())->addSelect([
            'doanh_thu_truoc' => BaoCaoBanHang::donHoanThanhKyTruoc($this->loc())
                ->whereColumn('don_hang.don_vi_id', 'org_units.id')
                ->selectRaw('coalesce(sum(tong_tien), 0)'),
            'don_cho' => DB::table('don_hang')
                ->where('kenh', 'truc_tuyen')
                ->where('trang_thai', 'cho_xac_nhan')
                ->whereColumn('don_hang.don_vi_id', 'org_units.id')
                ->selectRaw('count(*)'),
        ]);
    }
}
