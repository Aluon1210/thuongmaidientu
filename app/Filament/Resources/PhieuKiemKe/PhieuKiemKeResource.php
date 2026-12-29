<?php

namespace App\Filament\Resources\PhieuKiemKe;

use App\Filament\Resources\PhieuKiemKe\Pages\ListPhieuKiemKe;
use App\Filament\Resources\PhieuKiemKe\Pages\XemPhieuKiemKe;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Filament\VietHoaChuDau;
use App\Models\PhieuKiemKe;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Phieu kiem ke (thiet ke: kho-11-man-hinh-dem). Moi lan ghi di qua App\Actions\KiemKe.
 */
class PhieuKiemKeResource extends Resource
{
    use VietHoaChuDau;

    public const MAU = ['ban_nhap' => 'gray', 'cho_duyet' => 'warning', 'hoan_thanh' => 'success', 'da_huy' => 'danger'];

    protected static ?string $model = PhieuKiemKe::class;

    protected static ?string $slug = 'phieu-kiem-ke';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Kiểm kê';

    protected static ?string $modelLabel = 'phiếu kiểm kê';

    protected static ?string $pluralModelLabel = 'phiếu kiểm kê';

    /**
     * Ranh gioi pham vi: danh sach va mo tung phieu deu di qua day.
     *
     * @return Builder<PhieuKiemKe>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return PhieuKiemKe::query()->trongPhamVi($user)->with(['donVi', 'nguoiTao']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có phiếu kiểm kê nào')
            ->columns([
                TextColumn::make('id')->label('Phiếu')->prefix('#')->searchable(),
                TextColumn::make('created_at')->label('Lập lúc')->dateTime('d/m/Y H:i', PhieuNhapHangResource::GIO),
                TextColumn::make('loai')->label('Loại')->formatStateUsing(fn (string $state): string => PhieuKiemKe::LOAI[$state] ?? $state),
                TextColumn::make('donVi.name')->label('Đơn vị')->wrap(),
                TextColumn::make('nguoiTao.name')->label('Người lập'),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PhieuKiemKe::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('loai')->label('Loại')->options(PhieuKiemKe::LOAI),
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(PhieuKiemKe::TRANG_THAI),
                SelectFilter::make('don_vi_id')->label('Đơn vị')->options(fn (): array => PhieuNhapHangResource::noiNhan()),
            ])
            ->recordActions([
                ViewAction::make()->label(fn (PhieuKiemKe $record): string => self::demDuoc($record) ? 'Đếm' : 'Xem'),
            ]);
    }

    public static function demDuoc(PhieuKiemKe $phieu): bool
    {
        // Chu doanh nghiep vuot qua quy tac phan quyen nen kiem trang thai rieng.
        return $phieu->trang_thai === 'ban_nhap' && self::canEdit($phieu);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhieuKiemKe::route('/'),
            'view' => XemPhieuKiemKe::route('/{record}'),
        ];
    }
}
