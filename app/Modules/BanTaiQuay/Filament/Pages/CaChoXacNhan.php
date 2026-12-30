<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Ca da dong cho quan ly xac nhan (the QUAY-12). Pham vi va luat theo QuyTacDuyet.
 */
class CaChoXacNhan extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'ca-cho-xac-nhan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Ca chờ xác nhận';

    protected static ?string $title = 'Ca chờ xác nhận';

    protected string $view = 'filament.pages.ca-cho-xac-nhan';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(QuyTacDuyet::QUYEN) === true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => app(QuyTacDuyet::class)->locDuyetDuoc(
                // Them ca quen dong: chua dong va mo truoc 0 gio hom nay.
                CaLam::query()->with(['donVi', 'thuNgan'])->whereNull('xac_nhan_luc')->where(fn ($q) => $q->whereNotNull('dong_luc')
                    ->orWhere('mo_luc', '<', now('Asia/Ho_Chi_Minh')->startOfDay()->utc())),
                self::nguoi(), 'don_vi_id', ['thu_ngan_id'],
            ))
            ->defaultSort('dong_luc', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Không có ca nào chờ xác nhận hay quên đóng')
            ->columns([
                // Gop thanh dong phu de nut Xac nhan nam trong khung o 1280px. Filament bo dong phu khi o trong,
                // nen cot chinh phai la cot luon co gia tri (mo_luc, khong phai dong_luc).
                TextColumn::make('thuNgan.name')->label('Thu ngân')->wrap()
                    ->description(fn (CaLam $record): string => $record->donVi->name),
                TextColumn::make('mo_luc')->label('Mở lúc')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)
                    ->description(fn (CaLam $record): string => $record->dong_luc === null ? 'Quên đóng' : 'Đóng '.$record->dong_luc->setTimezone(SanPhamForm::MUI_GIO)->format('d/m/Y H:i')),
                TextColumn::make('tien_mat_dem_duoc')->label('Đếm được')->alignEnd()->placeholder('Chưa đếm')->formatStateUsing(fn (int $state, CaLam $record): string => TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id)))
                    ->description(fn (CaLam $record): ?string => $record->tien_mat_du_kien === null ? null : 'Dự kiến '.TienIch::tien($record->tien_mat_du_kien, OrgUnit::tienTeCua($record->don_vi_id))),
                TextColumn::make('chenh_lech')->label('Chênh lệch')->state(fn (CaLam $record): ?string => $record->dong_luc === null ? null : CaLam::chenhLech($record->tien_mat_du_kien, $record->tien_mat_dem_duoc, OrgUnit::tienTeCua($record->don_vi_id))),
                TextColumn::make('ghi_chu')->label('Ghi chú')->wrap()->placeholder('—'),
            ])
            ->recordActions([
                Action::make('xacNhan')->label('Xác nhận')->button()
                    ->visible(fn (CaLam $record): bool => $record->dong_luc !== null)
                    ->requiresConfirmation()
                    ->modalHeading('Xác nhận ca?')
                    ->modalDescription(fn (CaLam $record): string => CaLam::chenhLech($record->tien_mat_du_kien, $record->tien_mat_dem_duoc, OrgUnit::tienTeCua($record->don_vi_id)).'. Xác nhận rồi thì không sửa được.')
                    // CaLamViec tu mo giao dich.
                    ->databaseTransaction(false)
                    ->action(function (CaLam $record): void {
                        try {
                            app(CaLamViec::class)->xacNhan(self::nguoi(), $record->id);
                            Notification::make()->success()->title('Đã xác nhận ca.')->send();
                        } catch (ValidationException|AuthorizationException $loi) {
                            Notification::make()->danger()->title($loi->getMessage())->send();
                        }
                    }),
            ]);
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
