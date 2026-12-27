<?php

namespace App\Modules\ThanhToan\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Models\TienVe;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Tien da ve ma chua gan vao don nao (the QUAY-16). Tai khoan nhan la cua cong ty nen chi don vi goc thay.
 */
class TienVeChuaKhop extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'tien-ve-chua-khop';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Tiền về chưa khớp';

    protected static ?string $title = 'Tiền về chưa khớp';

    protected string $view = 'filament.pages.tien-ve-chua-khop';

    public static function canAccess(): bool
    {
        /** @var User|null $nguoi */
        $nguoi = Auth::user();

        return $nguoi !== null && $nguoi->can(DoiChieuTienVe::QUYEN)
            && $nguoi->activeUnit() !== null && $nguoi->activeUnit()->parent_id === null;
    }

    protected function getHeaderActions(): array
    {
        // Chua noi ngan hang (QD-13) thi ke toan xem sao ke roi nhap tay; don web co ma trung se tu chot.
        return [
            Action::make('nhapTien')->label('Nhập tiền đã về')
                ->modalSubmitActionLabel('Ghi nhận')
                ->schema([
                    TextInput::make('so_tien')->label('Số tiền (đ)')->integer()->minValue(1)->required()->inputMode('numeric'),
                    TextInput::make('noi_dung')->label('Nội dung chuyển khoản')->required()->maxLength(500)->helperText('Chép đúng như sao kê, có mã đơn.'),
                    TextInput::make('ma_giao_dich')->label('Mã giao dịch ngân hàng')->required()->maxLength(100),
                ])
                ->action(function (array $data, Action $action): void {
                    abort_unless(self::canAccess(), 403);
                    /** @var User $nguoi */
                    $nguoi = Auth::user();
                    try {
                        app(DoiChieuTienVe::class)->nhan((int) $data['so_tien'], $data['noi_dung'], $data['ma_giao_dich'], $nguoi);
                    } catch (ValidationException $loi) {
                        Notification::make()->danger()->title(collect($loi->errors())->flatten()->first())->send();
                        $action->halt();
                    }
                    Notification::make()->success()->title('Đã ghi nhận khoản tiền.')->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => TienVe::query()->whereNull('don_hang_id')->whereNull('xu_ly_luc')->with('nguoiNhap'))
            ->defaultSort('nhan_luc', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Không có khoản tiền nào chờ xử lý')
            ->columns([
                TextColumn::make('nhan_luc')->label('Nhận lúc')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)->sortable(),
                TextColumn::make('so_tien')->label('Số tiền')->alignEnd()->formatStateUsing(fn (int $state): string => TienIch::tien($state)),
                TextColumn::make('noi_dung')->label('Nội dung')->wrap()->searchable(),
                TextColumn::make('ma_giao_dich')->label('Mã giao dịch')->searchable(),
                TextColumn::make('nguon')->label('Nguồn')
                    ->state(fn (TienVe $record): string => $record->nguon === 'bam_tay' ? (string) $record->nguoiNhap?->name.' (bấm tay)' : 'Ngân hàng báo'),
                TextColumn::make('ly_do')->label('Lý do')->wrap()->state(fn (TienVe $record): string => app(DoiChieuTienVe::class)->lyDo($record)),
            ])
            ->recordActions([
                Action::make('daXuLy')->label('Đã xử lý')->button()
                    ->modalHeading('Đánh dấu đã xử lý')
                    ->schema([Textarea::make('ghi_chu')->label('Đã xử lý thế nào')->required()->maxLength(255)])
                    ->action(function (TienVe $record, array $data): void {
                        abort_unless(self::canAccess(), 403);
                        /** @var User $nguoi */
                        $nguoi = Auth::user();
                        app(DoiChieuTienVe::class)->daXuLy($record->id, $nguoi, $data['ghi_chu'])
                            ? Notification::make()->success()->title('Đã đánh dấu xử lý.')->send()
                            : Notification::make()->danger()->title('Khoản này vừa được gắn đơn hoặc đã xử lý.')->send();
                    }),
            ]);
    }
}
