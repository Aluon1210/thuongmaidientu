<?php

namespace App\Modules\ThanhToan\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Models\TienVe;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Khoan chuyen khoan go tay da gan don, cho so voi sao ke. Don vi goc danh dau; cua hang chi xem pham vi minh.
 */
class DoiChieuChuyenKhoan extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'doi-chieu-chuyen-khoan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Đối chiếu chuyển khoản';

    protected static ?string $title = 'Đối chiếu chuyển khoản';

    protected string $view = 'filament.pages.tien-ve-chua-khop';

    public static function canAccess(): bool
    {
        /** @var User|null $nguoi */
        $nguoi = Auth::user();

        return $nguoi !== null && $nguoi->can(DoiChieuTienVe::QUYEN) && $nguoi->activeUnit() !== null
            && ! $nguoi->activeUnit()->anMoDun('sepay');
    }

    public static function getNavigationBadge(): ?string
    {
        $so = self::truyVan()->where('tien_ve.doi_chieu', 'khong_thay')->count();

        return $so === 0 ? null : (string) $so;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        $trangThai = ['khop' => 'Đã khớp', 'khong_thay' => 'Không thấy tiền'];

        return $table
            ->query(fn () => self::truyVan()
                ->join('org_units', 'org_units.id', '=', 'don_hang.don_vi_id')
                ->select(['tien_ve.*', 'org_units.name as cua_hang'])
                ->with(['nguoiNhap', 'nguoiDoiChieu']))
            ->defaultSort('nhan_luc', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Không có khoản nào cần đối chiếu')
            ->filters([
                SelectFilter::make('trang_thai')->label('Trạng thái')
                    ->options(['chua_xong' => 'Chưa đối chiếu và không thấy tiền'] + $trangThai)
                    ->default('chua_xong')
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'chua_xong' => $query->where(fn (Builder $q) => $q->whereNull('tien_ve.doi_chieu')->orWhere('tien_ve.doi_chieu', 'khong_thay')),
                        'khop', 'khong_thay' => $query->where('tien_ve.doi_chieu', $data['value']),
                        default => $query,
                    }),
            ])
            ->columns([
                TextColumn::make('nhan_luc')->label('Ngày')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)->sortable(),
                TextColumn::make('cua_hang')->label('Cửa hàng')->wrap(),
                TextColumn::make('nguoiNhap.name')->label('Người gõ'),
                TextColumn::make('don_hang_id')->label('Đơn')->formatStateUsing(fn (int $state): string => TienIch::ma($state)),
                TextColumn::make('ma_giao_dich')->label('Mã giao dịch')->searchable(),
                TextColumn::make('so_tien')->label('Số tiền')->alignEnd()->formatStateUsing(fn (int $state): string => TienIch::tien($state)),
                TextColumn::make('trang_thai')->label('Đối chiếu')->badge()->wrap()
                    ->state(fn (TienVe $record): string => $trangThai[$record->doi_chieu] ?? 'Chưa đối chiếu')
                    ->color(fn (TienVe $record): string => match ($record->doi_chieu) {
                        'khop' => 'success',
                        'khong_thay' => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (TienVe $record): ?string => $record->doi_chieu_luc === null ? null : implode(' · ', array_filter([
                        $record->nguoiDoiChieu->name ?? 'Ngân hàng báo',
                        $record->doi_chieu_luc->timezone(SanPhamForm::MUI_GIO)->format('d/m H:i'),
                        $record->ghi_chu_doi_chieu,
                    ]))),
            ])
            ->recordActions([
                $this->nut('daKhop', 'Đã khớp sao kê', true)->color('success')
                    ->visible(fn (TienVe $record): bool => TienVeChuaKhop::canAccess() && $record->doi_chieu !== 'khop'),
                $this->nut('khongThay', 'Không thấy tiền', false)->color('danger')
                    ->visible(fn (TienVe $record): bool => TienVeChuaKhop::canAccess() && $record->doi_chieu === null),
            ]);
    }

    private function nut(string $ten, string $nhan, bool $khop): Action
    {
        return Action::make($ten)->label($nhan)->button()
            ->modalHeading($nhan)
            ->modalDescription(fn (TienVe $record): string => 'Đơn '.TienIch::ma((int) $record->don_hang_id).' · mã '.$record->ma_giao_dich.' · '.TienIch::tien($record->so_tien))
            ->modalSubmitActionLabel($nhan)
            ->schema([Textarea::make('ghi_chu')->label('Ghi chú')->required(! $khop)->maxLength(255)])
            ->action(function (TienVe $record, array $data) use ($khop): void {
                // Cung dieu kien voi trang chua khop: co quyen va dang lam o don vi goc.
                abort_unless(TienVeChuaKhop::canAccess(), 403);
                /** @var User $nguoi */
                $nguoi = Auth::user();
                app(DoiChieuTienVe::class)->doiChieuSaoKe($record->id, $nguoi, $khop, (string) ($data['ghi_chu'] ?? ''))
                    ? Notification::make()->success()->title('Đã ghi kết quả đối chiếu.')->send()
                    : Notification::make()->danger()->title('Khoản này vừa được người khác đối chiếu.')->send();
            });
    }

    /** @return Builder<TienVe> khoan go tay da gan don, trong pham vi don vi dang lam viec */
    private static function truyVan(): Builder
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        return TienVe::query()
            ->join('don_hang', 'don_hang.id', '=', 'tien_ve.don_hang_id')
            ->where('tien_ve.nguon', 'bam_tay')
            ->whereIn('don_hang.don_vi_id', OrgUnit::queryVisibleTo($nguoi)->select('id'));
    }
}
