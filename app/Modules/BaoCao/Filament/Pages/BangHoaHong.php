<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Filament\Concerns\CoChonNuoc;
use App\Modules\BaoCao\Filament\Exports\HoaHongExporter;
use App\Modules\BaoCao\Models\HoaHong;
use App\Modules\BaoCao\Support\TongHopHoaHong;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * BC-09: ke toan va quan ly xem hoa hong theo thang va xuat Excel, chi trong pham vi don vi dang
 * lam viec. Xuat chay ngay (sync): moi thang chi vai tram dong, khong can tien trinh hang doi.
 */
class BangHoaHong extends Page implements HasTable
{
    use CoChonNuoc;
    use InteractsWithTable;

    protected static ?string $slug = 'bang-hoa-hong';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Bảng hoa hồng';

    protected static ?string $title = 'Bảng hoa hồng';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('View:BangHoaHong') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [$this->chonNuoc()];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            // Thang nam trong truy van gom nen doc thang tu bo loc ngay o day (baseQuery khong thay duoc truy van).
            ->query(fn (): Builder => $this->truyVan($this->thangDangXem()))
            // Man hinh hep: moi dong thanh mot the, nut cuoi dong khong bi day ra ngoai khung.
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có hoa hồng trong tháng này.')
            ->defaultSort('nhan_vien')
            ->columns([
                TextColumn::make('nhan_vien')->label('Nhân viên')->sortable(),
                TextColumn::make('cua_hang')->label('Cửa hàng')->sortable(),
                $this->cotTien('doanh_so', 'Doanh số'),
                $this->cotTien('tien_hoa_hong', 'Hoa hồng'),
            ])
            ->filters([
                Filter::make('ky')
                    ->schema([
                        Select::make('thang')->label('Tháng')
                            ->options(fn (): array => TongHopHoaHong::cacThang())
                            ->default(TongHopHoaHong::thangHopLe(null))
                            ->selectablePlaceholder(false),
                    ]),
            ])
            ->headerActions([
                ExportAction::make()
                    ->label('Xuất Excel')
                    ->exporter(HoaHongExporter::class)
                    ->formats([ExportFormat::Xlsx])
                    ->columnMapping(false)
                    ->fileName(fn (): string => 'hoa-hong-'.$this->thangDangXem())
                    ->visible(fn (): bool => self::canAccess())
                    ->before(function (ExportAction $action): void {
                        if (! $this->getFilteredTableQuery()?->exists()) {
                            Notification::make()->warning()->title('Tháng này chưa có hoa hồng để xuất.')->send();
                            $action->halt();
                        }
                    }),
            ]);
    }

    private function cotTien(string $ten, string $nhan): TextColumn
    {
        /** @var User $user */
        $user = Auth::user();
        $dinhDang = fn (mixed $state): string => TienIch::tien((int) $state, PhamViTien::tienTe($user));

        return TextColumn::make($ten)->label($nhan)->alignEnd()->sortable()
            ->formatStateUsing($dinhDang)
            ->summarize(Sum::make('tong')->label('Tổng')->formatStateUsing($dinhDang));
    }

    private function thangDangXem(): string
    {
        return TongHopHoaHong::thangHopLe($this->tableFilters['ky']['thang'] ?? null);
    }

    /** @return Builder<HoaHong> */
    private function truyVan(string $thang): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return PhamViTien::loc(TongHopHoaHong::truyVan($thang)
            ->whereIn('don_vi_id', OrgUnit::queryVisibleTo($user)->select('org_units.id')), $user);
    }
}
