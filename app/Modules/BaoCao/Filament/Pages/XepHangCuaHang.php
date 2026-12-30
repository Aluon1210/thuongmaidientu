<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Filament\Concerns\CoChonNuoc;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Cua hang trong pham vi nguoi xem, xep theo doanh thu don hoan thanh trong ky (da tru hang tra).
 * Vai tro khac chu can quyen "View:XepHangCuaHang".
 */
class XepHangCuaHang extends Page implements HasTable
{
    use CoChonNuoc;
    use InteractsWithTable;

    protected static ?string $slug = 'xep-hang-cua-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Xếp hạng cửa hàng';

    protected static ?string $title = 'Xếp hạng cửa hàng';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('View:XepHangCuaHang') ?? false;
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
        /** @var User $user */
        $user = Auth::user();

        return $table
            ->query(fn (): Builder => PhamViTien::loc(OrgUnit::queryVisibleTo($user), $user, 'org_units.id')->where('type', OrgUnitType::Store->value)->with('province'))
            ->description('Doanh thu tính theo đơn đã hoàn thành trong kỳ, đã trừ hàng trả. Cửa hàng chưa có đơn hoàn thành hiện '.TienIch::tien(0, PhamViTien::tienTe($user)).'.')
            // shortcut: khong phan trang vi moi pham vi chi co vai chuc cua hang; nhieu hon thi phan trang.
            ->paginated(false)
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('doanh_thu')->orderBy('code'))
            ->columns([
                TextColumn::make('hang')->label('Hạng')->rowIndex(),
                TextColumn::make('code')->label('Mã'),
                TextColumn::make('name')->label('Cửa hàng'),
                TextColumn::make('chuoi')->label('Chuỗi')->placeholder('—'),
                TextColumn::make('province.name')->label('Tỉnh')->placeholder('—'),
                TextColumn::make('so_don')->label('Số đơn')->alignEnd(),
                TextColumn::make('doanh_thu')
                    ->label('Doanh thu')
                    ->alignEnd()
                    ->formatStateUsing(fn (mixed $state): string => TienIch::tien((int) $state, PhamViTien::tienTe($user))),
            ])
            ->filters([
                Filter::make('ky')
                    ->schema(self::oKy())
                    // Them cot vao truy van goc; bo loc thuong chi them duoc dieu kien.
                    ->baseQuery(fn (Builder $query, array $data): Builder => self::congDon($query, $data)),
                SelectFilter::make('province_id')
                    ->label('Tỉnh / Thành phố')
                    ->options(fn (): array => OrgUnit::query()->where('type', OrgUnitType::Province->value)->where('quoc_gia_id', PhamViTien::nuoc($user))->orderBy('name')->pluck('name', 'id')->all())
                    ->visible(fn (): bool => $user->isOwner()),
            ]);
    }

    /**
     * O chon ky; bang tong quan dung chung.
     *
     * @return list<Select|DatePicker>
     */
    public static function oKy(): array
    {
        return [
            Select::make('ky')
                ->label('Kỳ')
                ->options(BaoCaoBanHang::KY)
                ->default('thang-nay')
                ->selectablePlaceholder(false)
                ->live(),
            DatePicker::make('tu')->label('Từ ngày')->visible(fn (Get $get): bool => $get('ky') === 'khac'),
            DatePicker::make('den')->label('Đến ngày')->visible(fn (Get $get): bool => $get('ky') === 'khac'),
        ];
    }

    /**
     * Them ten chuoi, so don ban va doanh thu trong ky vao tung cua hang. Bang so sanh cua hang dung chung.
     *
     * @param  Builder<OrgUnit>  $query
     * @param  array<string, mixed>  $data
     * @return Builder<OrgUnit>
     */
    public static function congDon(Builder $query, array $data): Builder
    {
        $don = fn () => BaoCaoBanHang::donHoanThanh($data)->whereColumn('don_hang.don_vi_id', 'org_units.id');

        return $query->addSelect([
            'chuoi' => DB::table('org_units as c')
                ->select('c.name')
                ->where('c.type', OrgUnitType::Chain->value)
                ->whereColumn('c._lft', '<', 'org_units._lft')
                ->whereColumn('c._rgt', '>', 'org_units._rgt')
                ->limit(1),
            // Don tra hang la don am co don_goc_id: tinh vao doanh thu, khong tinh vao so don.
            'so_don' => $don()->whereNull('don_goc_id')->selectRaw('count(*)'),
            'doanh_thu' => $don()->selectRaw('coalesce(sum(tong_tien), 0)'),
        ]);
    }
}
