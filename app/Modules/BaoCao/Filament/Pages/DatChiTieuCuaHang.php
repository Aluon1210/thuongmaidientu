<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * BC-02: cap tren (chuoi, vung, doanh nghiep) dat chi tieu doanh so thang cho tung cua hang trong
 * pham vi. Khong hien cua hang ma chinh nguoi dung dang quan ly (phai la cap tren that su).
 */
class DatChiTieuCuaHang extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'dat-chi-tieu-cua-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Đặt chỉ tiêu cửa hàng';

    protected static ?string $title = 'Đặt chỉ tiêu cửa hàng';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(BaoCaoBanHang::QUYEN_DAT_CHI_TIEU_THANG) ?? false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->cuaHangTrongPhamVi())
            // Man hinh hep: moi dong thanh mot the, nut cuoi dong khong bi day ra ngoai khung.
            ->stackedOnMobile()
            ->emptyStateHeading('Không có cửa hàng nào trong phạm vi bạn là cấp trên.')
            ->columns([
                TextColumn::make('name')->label('Cửa hàng')->description(fn (OrgUnit $record): string => $record->code),
                TextColumn::make('chi_tieu')->label('Chỉ tiêu tháng này')->alignEnd()
                    ->state(fn (OrgUnit $record): ?int => BaoCaoBanHang::chiTieuCuaHang($record, self::thang()))
                    ->formatStateUsing(fn (?int $state, OrgUnit $record): string => $state === null ? 'Chưa đặt' : TienIch::tien($state, OrgUnit::tienTeCua($record->id))),
            ])
            ->recordActions([$this->dat()]);
    }

    private function dat(): Action
    {
        return Action::make('dat')->label('Đặt chỉ tiêu')->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading(fn (OrgUnit $record): string => 'Đặt chỉ tiêu tháng này cho '.$record->name)
            ->modalSubmitActionLabel('Lưu')
            ->fillForm(fn (OrgUnit $record): array => ['so_tien' => BaoCaoBanHang::chiTieuCuaHang($record, self::thang())])
            ->schema([
                TextInput::make('so_tien')->label(fn (OrgUnit $record): string => 'Chỉ tiêu ('.TienIch::kyHieu(OrgUnit::tienTeCua($record->id)).')')->integer()->minValue(0)->maxValue(1_000_000_000_000)->suffix(fn (OrgUnit $record): string => TienIch::kyHieu(OrgUnit::tienTeCua($record->id)))->required(),
            ])
            ->action(function (OrgUnit $record, array $data): void {
                try {
                    BaoCaoBanHang::datChiTieuCuaHang(self::nguoi(), $record, self::thang(), (int) $data['so_tien']);
                } catch (AuthorizationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->send();

                    return;
                }
                Notification::make()->success()->title('Đã lưu chỉ tiêu')->send();
            });
    }

    /** @return Builder<OrgUnit> */
    private function cuaHangTrongPhamVi(): Builder
    {
        $user = self::nguoi();
        $query = OrgUnit::query()->where('type', OrgUnitType::Store);

        if ($user->isOwner()) {
            return $query;
        }

        $active = $user->activeUnit();

        if ($active === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('id', OrgUnit::queryWithin($active)->select('org_units.id'))->whereKeyNot($active->id);
    }

    private static function thang(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Ho_Chi_Minh');
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
