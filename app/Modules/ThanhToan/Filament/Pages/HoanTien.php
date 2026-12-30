<?php

namespace App\Modules\ThanhToan\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use App\Modules\ThanhToan\Models\ThanhToan;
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
use UnitEnum;

/**
 * Khoan chuyen khoan can hoan cho khach (the WEB-03, QD-21): chuyen tay roi danh dau. Cung nguoi voi tien ve chua khop.
 */
class HoanTien extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'hoan-tien';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Cần hoàn tiền';

    protected static ?string $title = 'Cần hoàn tiền';

    protected string $view = 'filament.pages.tien-ve-chua-khop';

    public static function canAccess(): bool
    {
        return TienVeChuaKhop::canAccess();
    }

    public static function getNavigationBadge(): ?string
    {
        $cho = self::truyVan()->count();

        return $cho === 0 ? null : (string) $cho;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => self::truyVan()
                ->join('don_hang', 'don_hang.id', '=', 'thanh_toan.don_hang_id')
                ->select(['thanh_toan.*', 'don_hang.ten_nguoi_nhan', 'don_hang.so_dien_thoai_nhan'])
                // Don tra hang ghi ly do o ghi_chu.
                ->selectRaw('coalesce(don_hang.ly_do_huy, don_hang.ghi_chu) as ly_do'))
            ->defaultSort('thanh_toan.id')
            ->stackedOnMobile()
            ->emptyStateHeading('Không có khoản nào cần hoàn')
            ->columns([
                TextColumn::make('don_hang_id')->label('Đơn')->formatStateUsing(fn (int $state): string => TienIch::ma($state)),
                TextColumn::make('so_tien')->label('Cần hoàn')->alignEnd()->formatStateUsing(fn (int $state): string => TienIch::tien(-$state)),
                TextColumn::make('ten_nguoi_nhan')->label('Khách')->description(fn (ThanhToan $record): ?string => SoDienThoai::hien($record->getAttribute('so_dien_thoai_nhan')))->wrap(),
                TextColumn::make('ly_do')->label('Lý do')->wrap(),
                TextColumn::make('created_at')->label('Từ lúc')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO),
            ])
            ->recordActions([
                Action::make('daHoan')->label('Đã hoàn')->button()
                    ->modalHeading('Đánh dấu đã hoàn tiền')
                    ->modalDescription(fn (ThanhToan $record): string => 'Chỉ bấm sau khi đã chuyển '.TienIch::tien(-$record->so_tien).' lại cho khách. Không sửa lại được.')
                    ->modalSubmitActionLabel('Đã hoàn')
                    ->schema([TextInput::make('ma_giao_dich')->label('Mã giao dịch hoàn tiền')->required()->maxLength(100)])
                    ->action(function (ThanhToan $record, array $data): void {
                        abort_unless(self::canAccess(), 403);
                        /** @var User $nguoi */
                        $nguoi = Auth::user();
                        app(GhiThanhToan::class)->daHoan((int) $record->getKey(), $nguoi, $data['ma_giao_dich'])
                            ? Notification::make()->success()->title('Đã ghi hoàn tiền.')->send()
                            : Notification::make()->danger()->title('Khoản này đã được đánh dấu rồi.')->send();
                    }),
            ]);
    }

    /** @return Builder<ThanhToan> */
    private static function truyVan()
    {
        return ThanhToan::query()->where(['thanh_toan.hinh_thuc' => 'chuyen_khoan', 'thanh_toan.trang_thai' => 'cho_thanh_toan'])->where('so_tien', '<', 0);
    }
}
