<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\BanTaiQuay\Actions\DuyetGiamGia;
use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Yeu cau giam gia cho quan ly duyet. Pham vi va luat theo QuyTacDuyet.
 */
class DuyetGiamGiaQuay extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'duyet-giam-gia';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Duyệt giảm giá';

    protected static ?string $title = 'Duyệt giảm giá';

    protected string $view = 'filament.pages.ca-cho-xac-nhan';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(QuyTacDuyet::QUYEN) === true;
    }

    public static function getNavigationBadge(): ?string
    {
        $so = self::choDuyet()->count();

        return $so === 0 ? null : (string) $so;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => self::choDuyet()->with(['donVi', 'nguoiGui']))
            ->defaultSort('id')
            ->stackedOnMobile()
            // Thu ngan dang dung cho: yeu cau moi phai tu hien.
            ->poll('10s')
            ->emptyStateHeading('Không có yêu cầu giảm giá nào chờ duyệt')
            ->columns([
                TextColumn::make('donVi.name')->label('Cửa hàng')->wrap(),
                TextColumn::make('nguoiGui.name')->label('Thu ngân'),
                TextColumn::make('created_at')->label('Gửi lúc')->dateTime('d/m H:i', SanPhamForm::MUI_GIO),
                TextColumn::make('hang')->label('Hàng')->wrap()->listWithLineBreaks()->state(fn (YeuCauGiamGia $record): array => self::hang($record)),
                TextColumn::make('tien_hang')->label('Tiền hàng')->alignEnd()->formatStateUsing(fn (int $state, YeuCauGiamGia $record): string => TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id))),
                TextColumn::make('tien_giam')->label('Giảm')->alignEnd()->weight('bold')
                    ->formatStateUsing(fn (int $state, YeuCauGiamGia $record): string => TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id)).' ('.round($state * 100 / max(1, $record->tien_hang), 1).'%)'),
                TextColumn::make('ly_do')->label('Lý do')->wrap(),
            ])
            ->recordActions([
                $this->nut('duyet', 'Duyệt', true),
                $this->nut('tuChoi', 'Từ chối', false),
            ]);
    }

    private function nut(string $ten, string $nhan, bool $dongY): Action
    {
        return Action::make($ten)->label($nhan)->button()->color($dongY ? 'success' : 'gray')
            ->requiresConfirmation()
            ->modalHeading($nhan.' giảm giá?')
            ->modalDescription(fn (YeuCauGiamGia $record): string => $record->nguoiGui->name.' giảm '.TienIch::tien($record->tien_giam, OrgUnit::tienTeCua($record->don_vi_id)).' trên '.TienIch::tien($record->tien_hang, OrgUnit::tienTeCua($record->don_vi_id)).' · '.$record->ly_do)
            ->databaseTransaction(false)
            ->action(function (YeuCauGiamGia $record) use ($dongY): void {
                try {
                    app(DuyetGiamGia::class)->duyet(self::nguoi(), $record->id, $dongY);
                    Notification::make()->success()->title($dongY ? 'Đã duyệt giảm giá.' : 'Đã từ chối.')->send();
                } catch (ValidationException|AuthorizationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->send();
                }
            });
    }

    /** @return Builder<YeuCauGiamGia> */
    private static function choDuyet(): Builder
    {
        return app(QuyTacDuyet::class)->locDuyetDuoc(
            YeuCauGiamGia::query()->where('trang_thai', 'cho_duyet'), self::nguoi(), 'don_vi_id', ['nguoi_gui_id'],
        );
    }

    /** @return list<string> "so luong x ten" theo gia va ten hien tai */
    private static function hang(YeuCauGiamGia $y): array
    {
        $ten = DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->whereIn('bien_the.id', array_keys($y->gio))->pluck('san_pham.ten', 'bien_the.id');

        return array_map(fn (int $id, int $so): string => $so.' × '.($ten[$id] ?? 'hàng đã xóa'), array_keys($y->gio), array_values($y->gio));
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
