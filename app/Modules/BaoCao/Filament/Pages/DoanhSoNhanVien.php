<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use BackedEnum;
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
 * Doanh so tung nhan vien: don tai quay trong pham vi don vi dang lam viec cua quan ly (khong phai
 * pham vi cua nguoi ban). Gom ca nguoi da nghi hoac chuyen noi khac nhung co don trong ky, de tong
 * khop doanh thu don quay cua pham vi (the BC-01). Cach tinh dung chung voi BC-04, da tru don tra.
 */
class DoanhSoNhanVien extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'doanh-so-nhan-vien';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Doanh số nhân viên';

    protected static ?string $title = 'Doanh số nhân viên';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(BaoCaoBanHang::QUYEN_DOANH_SO_THEO_NGUOI_BAN) ?? false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->truyVan(['ky' => 'thang-nay']))
            ->emptyStateHeading('Chưa có số liệu nào trong kỳ này.')
            ->defaultSort('tien', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nhân viên')->description(fn (User $record): ?string => $record->ma_nhan_vien),
                TextColumn::make('so_don')->label('Số đơn')->alignEnd()->summarize(Sum::make()->label('Tổng')),
                TextColumn::make('tien')->label('Doanh số')->alignEnd()
                    ->formatStateUsing(fn (mixed $state): string => number_format((int) $state, 0, ',', '.').'đ')
                    ->summarize(Sum::make()->label('Tổng')->formatStateUsing(fn (mixed $state): string => number_format((int) $state, 0, ',', '.').'đ')),
            ])
            ->filters([
                Filter::make('ky')
                    ->schema(XepHangCuaHang::oKy())
                    // Them cot vao truy van goc; bo loc thuong chi them duoc dieu kien nen phai tu xay lai tu dau.
                    ->baseQuery(fn (Builder $query, array $data): Builder => $this->truyVan($data)),
            ]);
    }

    /**
     * Don tai quay cua cac don vi trong pham vi dang lam viec (khong phai pham vi cua nguoi ban),
     * nguoi ban gom ca ai da nghi hoac chuyen noi khac nhung co don trong ky.
     *
     * @param  array<string, mixed>  $loc
     * @return Builder<User>
     */
    private function truyVan(array $loc): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        $don = BaoCaoBanHang::donHoanThanh($loc)
            ->whereIn('don_hang.don_vi_id', OrgUnit::queryVisibleTo($user)->select('org_units.id'));

        // theoNguoiBan() chi noi so lieu vao dung nguoi duoc dua vao; o day lay toan bo nguoi roi loc
        // lai theo pham vi HOAC co dong gom (co don trong $don), de khong bo sot nguoi da nghi/chuyen.
        return BaoCaoBanHang::theoNguoiBan($don, User::query())
            ->where(fn (Builder $q): Builder => $q
                ->whereIn('users.id', User::query()->staffVisibleTo($user)->select('users.id'))
                ->orWhereNotNull('gom.nguoi_ban_id'));
    }
}
