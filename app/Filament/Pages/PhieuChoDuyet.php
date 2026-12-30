<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Support\ChoDuyet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Phieu kho dang cho duyet (KHO-07). Duyet o trang cua phieu, noi thay du cac dong hang.
 */
class PhieuChoDuyet extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'cho-duyet';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?int $navigationSort = -2;

    protected static ?string $navigationLabel = 'Chờ duyệt';

    protected static ?string $title = 'Chờ duyệt';

    protected string $view = 'filament.pages.phieu-cho-duyet';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(QuyTacDuyet::QUYEN) === true;
    }

    public static function getNavigationBadge(): ?string
    {
        $so = ChoDuyet::dem(self::nguoi());

        return $so === 0 ? null : (string) $so;
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (int $page, int $recordsPerPage) => ChoDuyet::trang(self::nguoi(), $recordsPerPage, $page))
            ->recordUrl(fn (array $record): string => $record['url'])
            ->stackedOnMobile()
            ->emptyStateHeading('Không có phiếu nào chờ duyệt')
            ->columns([
                TextColumn::make('ten_loai')->label('Loại phiếu'),
                TextColumn::make('id')->label('Số phiếu')->prefix('#'),
                TextColumn::make('noi')->label('Nơi')->wrap(),
                TextColumn::make('nguoi_lap')->label('Người lập'),
                TextColumn::make('cho_tu')->label('Chờ từ')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO),
                TextColumn::make('tong_tien')->label('Tổng tiền')->alignEnd()->placeholder('—')->formatStateUsing(fn (int $state, array $record): string => TienIch::tien($state, $record['tien_te'])),
            ])
            ->recordActions([
                Action::make('xem')->label('Xem và duyệt')->icon(Heroicon::OutlinedEye)->url(fn (array $record): string => $record['url']),
            ]);
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
