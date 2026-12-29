<?php

namespace App\Modules\NoiDung\Filament\Resources\BaiViet;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Filament\VietHoaChuDau;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\CreateBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\EditBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\ListBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Schemas\BaiVietForm;
use App\Modules\NoiDung\Models\BaiViet;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Tin tuc va trang tinh (ND-01). Quyen o BaiVietPolicy; khong co xoa han.
 */
class BaiVietResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = BaiViet::class;

    protected static ?string $slug = 'bai-viet';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    protected static ?string $navigationLabel = 'Bài viết';

    protected static ?string $modelLabel = 'bài viết';

    protected static ?string $pluralModelLabel = 'bài viết';

    protected static ?string $recordTitleAttribute = 'tieu_de';

    public static function form(Schema $schema): Schema
    {
        return BaiVietForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có bài viết nào')
            ->columns([
                TextColumn::make('tieu_de')->label('Tiêu đề')->searchable()->wrap(),
                TextColumn::make('loai')->label('Loại')->formatStateUsing(fn (string $state): string => BaiViet::LOAI[$state] ?? $state),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->state(fn (BaiViet $record): string => $record->trashed() ? 'Trong thùng rác' : self::nhanTrangThai($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Đã đăng' => 'success', 'Hẹn giờ' => 'info', 'Chờ duyệt' => 'warning', 'Trong thùng rác' => 'danger', default => 'gray',
                    }),
                TextColumn::make('dang_luc')->label('Thời điểm đăng')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)->placeholder('—'),
                TextColumn::make('nguoiViet.name')->label('Người viết'),
            ])
            ->filters([
                SelectFilter::make('loai')->label('Loại')->options(BaiViet::LOAI),
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(BaiViet::TRANG_THAI),
                TrashedFilter::make()->label('Thùng rác'),
            ])
            ->recordActions([
                ViewAction::make()->visible(fn (BaiViet $record): bool => ! self::canEdit($record))
                    ->mutateRecordDataUsing(fn (array $data, BaiViet $record): array => array_replace($data, [
                        'chuyenMuc' => $record->chuyenMuc()->pluck('chuyen_muc.id')->all(),
                        'seo' => $record->seo?->only(['title', 'description']) ?? [],
                    ])),
                EditAction::make(),
                DeleteAction::make()->label('Bỏ vào thùng rác'),
                RestoreAction::make()->label('Khôi phục'),
            ]);
    }

    private static function nhanTrangThai(BaiViet $baiViet): string
    {
        return $baiViet->trang_thai === 'da_dang' && $baiViet->dang_luc?->isFuture()
            ? 'Hẹn giờ'
            : (BaiViet::TRANG_THAI[$baiViet->trang_thai] ?? $baiViet->trang_thai);
    }

    /**
     * Mo duoc ca bai trong thung rac de khoi phuc.
     *
     * @return Builder<BaiViet>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return BaiViet::query()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBaiViet::route('/'),
            'create' => CreateBaiViet::route('/create'),
            'edit' => EditBaiViet::route('/{record}/edit'),
        ];
    }
}
