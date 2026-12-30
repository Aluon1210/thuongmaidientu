<?php

namespace App\Filament\Resources\SanPham\Tables;

use App\Filament\Resources\SanPham\SanPhamResource;
use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Models\GiaBanTheoNuoc;
use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\Nen\Support\TienIch;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SanPhamTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['nhomHang', 'anhDaiDien.media'])
                ->withCount('bienThe')
                ->addSelect(['gia_tu' => GiaBanTheoNuoc::query()
                    ->join('bien_the', 'bien_the.id', '=', 'gia_ban_theo_nuoc.bien_the_id')
                    ->whereColumn('bien_the.san_pham_id', 'san_pham.id')
                    ->where('quoc_gia_id', GiaBanTheoNuoc::nuocDangXem()[0])
                    ->selectRaw('min(gia_ban)')]))
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Không có sản phẩm nào')
            ->emptyStateDescription('Đổi từ khóa hoặc bộ lọc. Nếu chưa nhập hàng, hãy tạo nhóm hàng rồi thêm sản phẩm đầu tiên.')
            ->columns([
                ImageColumn::make('hinh')
                    ->label('Ảnh')
                    ->state(fn (SanPham $record): ?string => $record->anhDaiDien?->getFirstMediaUrl('tep', 'thu_nho'))
                    ->checkFileExistence(false)
                    ->imageSize(48),
                TextColumn::make('ten')
                    ->label('Tên sản phẩm')
                    ->wrap()
                    ->sortable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where('ten', 'like', "%{$search}%")
                        ->orWhereHas('bienThe', fn (Builder $bienThe): Builder => $bienThe->where('ma_hang', 'like', "%{$search}%"))),
                TextColumn::make('nhomHang.ten')->label('Nhóm')->placeholder('—'),
                TextColumn::make('gia_tu')
                    ->label('Giá từ')
                    ->placeholder('Chưa có giá')
                    ->formatStateUsing(fn (int|string $state): string => TienIch::tien($state, GiaBanTheoNuoc::nuocDangXem()[1])),
                TextColumn::make('bien_the_count')->label('Biến thể'),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => SanPham::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => ['da_dang' => 'success', 'cho_duyet' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('dang_luc')
                    ->label('Đăng lúc')
                    ->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('dang_hoat_dong')->label('Kinh doanh')->boolean(),
            ])
            ->filters([
                SelectFilter::make('nhom_hang_id')
                    ->label('Nhóm hàng')
                    ->options(fn (): array => NhomHang::luaChon())
                    ->searchable()
                    // Chon nhom cha thi hien ca san pham cua cac nhom con.
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->whereIn('nhom_hang_id', NhomHang::query()
                            ->whereKey($data['value'])
                            ->orWhere('nhom_cha_id', $data['value'])
                            ->select('id'))),
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(SanPham::TRANG_THAI),
                TernaryFilter::make('dang_hoat_dong')->label('Còn kinh doanh'),
            ])
            ->recordActions([
                Action::make('inTem')
                    ->label('In tem')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (SanPham $record): string => SanPhamResource::getUrl('in-tem', ['record' => $record]))
                    ->visible(fn (SanPham $record): bool => SanPhamResource::canView($record)),
                EditAction::make(),
            ]);
    }
}
