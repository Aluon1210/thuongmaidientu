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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Hoa don dien tu chua gui duoc (the HD-02), trong pham vi don vi cua nguoi xem.
 */
class HoaDonChuaGui extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'hoa-don-chua-gui';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Hóa đơn chưa gửi được';

    protected static ?string $title = 'Hóa đơn chưa gửi được';

    protected string $view = 'filament.pages.hoa-don-chua-gui';

    public static function canAccess(): bool
    {
        /** @var User|null $nguoi */
        $nguoi = Auth::user();

        return $nguoi !== null && $nguoi->can(LapHoaDon::QUYEN);
    }

    /** @return Builder<HoaDonDienTu> */
    private function truyVan(): Builder
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        return app(LapHoaDon::class)->trongPhamVi($nguoi)->where('trang_thai', '!=', 'da_gui')->with('donHang.donVi');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => $this->truyVan())
            ->defaultSort('created_at', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Không có hóa đơn nào chờ gửi')
            ->columns([
                TextColumn::make('don')->label('Đơn')->state(fn (HoaDonDienTu $record): string => $record->donHang->ma()),
                TextColumn::make('donHang.donVi.name')->label('Cửa hàng'),
                TextColumn::make('created_at')->label('Lập lúc')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)->sortable(),
                TextColumn::make('donHang.tong_tien')->label('Số tiền')->alignEnd()->formatStateUsing(fn (int $state): string => TienIch::tien($state)),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'loi' ? 'Lỗi' : 'Chờ gửi')
                    ->color(fn (string $state): string => $state === 'loi' ? 'danger' : 'warning'),
                TextColumn::make('loi')->label('Lỗi')->wrap(),
                TextColumn::make('so_lan_gui')->label('Đã gửi (lần)')->alignEnd(),
            ])
            ->recordActions([
                Action::make('suaNguoiMua')->label('Sửa người mua')->button()->color('gray')
                    ->visible(fn (HoaDonDienTu $record): bool => $record->trang_thai === 'loi')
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
                    ->action(function (HoaDonDienTu $record): void {
                        // Kiem lai o may chu: quyen va pham vi don vi.
                        abort_unless(self::canAccess(), 403);
                        abort_unless($this->truyVan()->whereKey($record->id)->exists(), 403);
                        $hoaDon = app(LapHoaDon::class)->gui($record->id);
                        match ($hoaDon?->trang_thai) {
                            'da_gui' => Notification::make()->success()->title('Đã gửi hóa đơn '.$hoaDon->so_hoa_don.'.')->send(),
                            null => Notification::make()->warning()->title('Hóa đơn này đang được gửi.')->send(),
                            default => Notification::make()->danger()->title('Chưa gửi được: '.$hoaDon->loi)->send(),
                        };
                    }),
            ]);
    }
}
