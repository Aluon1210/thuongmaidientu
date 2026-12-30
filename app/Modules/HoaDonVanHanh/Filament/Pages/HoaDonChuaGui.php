<?php

namespace App\Modules\HoaDonVanHanh\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\HoaDonVanHanh\Actions\LapHoaDon;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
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
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Hoa don dien tu (HD-02, HD-03) trong pham vi don vi cua nguoi xem. Mac dinh chi hien hoa don chua
 * gui; dong dieu chinh, thay the nam ngay duoi hoa don goc.
 */
class HoaDonChuaGui extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'hoa-don-chua-gui';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Hóa đơn điện tử';

    protected static ?string $title = 'Hóa đơn điện tử';

    protected string $view = 'filament.pages.hoa-don-chua-gui';

    public static function canAccess(): bool
    {
        /** @var User|null $nguoi */
        $nguoi = Auth::user();

        return $nguoi !== null && $nguoi->can(LapHoaDon::QUYEN) && ! $nguoi->activeUnit()?->anMoDun('hoa_don_dien_tu');
    }

    /** @return Builder<HoaDonDienTu> */
    private function truyVan(): Builder
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        return app(LapHoaDon::class)->trongPhamVi($nguoi)->with('donHang.donVi', 'hoaDonGoc');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => $this->truyVan())
            // Moi nhat truoc; dong dieu chinh di theo hoa don goc cua no.
            ->defaultSort(fn (Builder $query): Builder => $query->orderByRaw('coalesce(hoa_don_goc_id, id) desc')->orderBy('id'))
            ->filters([
                SelectFilter::make('xem')->label('Xem')
                    ->options(['chua_gui' => 'Chưa gửi được', 'da_gui' => 'Đã phát hành', 'bo' => 'Không phải gửi'])
                    ->default('chua_gui')
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'chua_gui' => $query->whereIn('trang_thai', ['cho_gui', 'loi']),
                        'da_gui', 'bo' => $query->where('trang_thai', $data['value']),
                        default => $query,
                    }),
            ])
            ->stackedOnMobile()
            ->emptyStateHeading('Không có hóa đơn nào')
            ->columns([
                TextColumn::make('don')->label('Đơn')->state(fn (HoaDonDienTu $record): string => $record->donHang->ma()),
                TextColumn::make('loai')->label('Loại')
                    ->formatStateUsing(fn (string $state): string => ['goc' => 'Hóa đơn gốc', 'dieu_chinh' => '↳ Điều chỉnh', 'thay_the' => '↳ Thay thế'][$state] ?? $state)
                    ->description(fn (HoaDonDienTu $record): ?string => $record->hoaDonGoc === null ? null
                        : 'Cho '.($record->hoaDonGoc->so_hoa_don === null ? 'hóa đơn đơn '.$record->hoaDonGoc->donHang->ma()
                            : 'số '.$record->hoaDonGoc->so_hoa_don.', ký hiệu '.$record->hoaDonGoc->ky_hieu.', ngày '.$record->hoaDonGoc->gui_luc?->timezone(SanPhamForm::MUI_GIO)->format('d/m/Y'))),
                TextColumn::make('so_hoa_don')->label('Số hóa đơn')->placeholder('—'),
                TextColumn::make('donHang.donVi.name')->label('Cửa hàng'),
                TextColumn::make('created_at')->label('Lập lúc')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)->sortable(),
                TextColumn::make('donHang.tong_tien')->label('Số tiền')->alignEnd()->formatStateUsing(fn (int $state): string => TienIch::tien($state)),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state): string => ['loi' => 'Lỗi', 'cho_gui' => 'Chờ gửi', 'da_gui' => 'Đã phát hành', 'bo' => 'Không phải gửi'][$state] ?? $state)
                    ->color(fn (string $state): string => ['loi' => 'danger', 'cho_gui' => 'warning', 'da_gui' => 'success'][$state] ?? 'gray'),
                TextColumn::make('loi')->label('Lỗi')->wrap(),
                TextColumn::make('so_lan_gui')->label('Đã gửi (lần)')->alignEnd(),
            ])
            ->recordActions([
                Action::make('suaNguoiMua')->label('Sửa người mua')->button()->color('gray')
                    ->visible(fn (HoaDonDienTu $record): bool => $record->trang_thai === 'loi' && $record->loai === 'goc')
                    ->modalHeading('Sửa người mua')
                    ->modalSubmitActionLabel('Lưu và gửi lại')
                    ->fillForm(fn (HoaDonDienTu $record): array => [
                        'ten' => $record->ten_nguoi_mua,
                        'ma_so_thue' => $record->ma_so_thue,
                        'dia_chi' => $record->dia_chi_nguoi_mua,
                        'email' => $record->email_nguoi_mua,
                    ])
                    ->schema([
                        TextInput::make('ten')->label('Tên người mua'),
                        TextInput::make('ma_so_thue')->label('Mã số thuế'),
                        TextInput::make('dia_chi')->label('Địa chỉ'),
                        TextInput::make('email')->label('Email'),
                    ])
                    ->action(function (array $data, HoaDonDienTu $record): void {
                        /** @var User $nguoi */
                        $nguoi = Auth::user();
                        try {
                            app(LapHoaDon::class)->suaNguoiMua($nguoi, $record->id, $data);
                        } catch (ValidationException $loi) {
                            if (isset($loi->errors()['hoa_don'])) {
                                Notification::make()->danger()->title($loi->errors()['hoa_don'][0])->send();

                                return;
                            }
                            // Doi khoa nguoi_mua.* sang o nhap cua hop dang mo.
                            $o = (string) $this->getMountedActionSchema()?->getStatePath();
                            throw ValidationException::withMessages(collect($loi->errors())
                                ->mapWithKeys(fn (array $tin, string $khoa): array => [str_replace('nguoi_mua', $o, $khoa) => $tin])->all());
                        }
                        Notification::make()->success()->title('Đã lưu người mua, hóa đơn đang được gửi lại.')->send();
                    }),
                Action::make('guiLai')->label('Gửi lại')->button()
                    ->visible(fn (HoaDonDienTu $record): bool => in_array($record->trang_thai, ['cho_gui', 'loi'], true))
                    ->action(function (HoaDonDienTu $record): void {
                        // Kiem lai o may chu: quyen va pham vi don vi.
                        abort_unless(self::canAccess(), 403);
                        abort_unless($this->truyVan()->whereKey($record->id)->exists(), 403);
                        $hoaDon = app(LapHoaDon::class)->gui($record->id);
                        match ($hoaDon?->trang_thai) {
                            'da_gui' => Notification::make()->success()->title('Đã gửi hóa đơn '.$hoaDon->so_hoa_don.'.')->send(),
                            'bo' => Notification::make()->success()->title('Phần trả, hủy đã gộp vào hóa đơn gốc, không phải gửi riêng.')->send(),
                            null => Notification::make()->warning()->title('Hóa đơn này đang được gửi.')->send(),
                            default => Notification::make()->danger()->title('Chưa gửi được: '.$hoaDon->loi)->send(),
                        };
                    }),
            ]);
    }
}
