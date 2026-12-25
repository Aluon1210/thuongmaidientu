<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Doanh so tung nhan vien trong pham vi dang lam viec cua quan ly. Cach tinh dung chung voi BC-04
 * (the BC-01), da tru don tra; chi don tai quay.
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
        /** @var User $user */
        $user = Auth::user();

        return $table
            ->query(fn (): Builder => BaoCaoBanHang::theoNguoiBan(BaoCaoBanHang::donHoanThanh(['ky' => 'thang-nay']), User::query()->staffVisibleTo($user)))
            ->emptyStateHeading('Chưa có số liệu nào trong kỳ này.')
            ->defaultSort('tien', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nhân viên')->description(fn (User $record): ?string => $record->ma_nhan_vien),
                TextColumn::make('so_don')->label('Số đơn')->alignEnd(),
                TextColumn::make('tien')->label('Doanh số')->alignEnd()
                    ->formatStateUsing(fn (mixed $state): string => number_format((int) $state, 0, ',', '.').'đ'),
            ])
            ->filters([
                Filter::make('ky')
                    ->schema(XepHangCuaHang::oKy())
                    ->baseQuery(fn (Builder $query, array $data): Builder => $this->locKy($query, $data)),
            ]);
    }

    /** Doi lai truy van voi ky da chon; bo loc chi them dieu kien nen phai tu xay lai tu dau. */
    private function locKy(Builder $query, array $data): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return BaoCaoBanHang::theoNguoiBan(BaoCaoBanHang::donHoanThanh($data), User::query()->staffVisibleTo($user));
    }
}
