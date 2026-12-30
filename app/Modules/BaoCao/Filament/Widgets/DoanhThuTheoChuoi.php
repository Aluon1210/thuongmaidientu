<?php

namespace App\Modules\BaoCao\Filament\Widgets;

use App\Modules\BaoCao\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Doanh thu trong ky cua tung chuoi co don vi dang xem. Chi hien voi nguoi co chuoi trong pham vi.
 */
class DoanhThuTheoChuoi extends TableWidget
{
    use ThuocTongQuan {
        canView as coQuyenXem;
    }

    private const KHOI = 'theo_chuoi';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && self::coQuyenXem() && self::chuoiThayDuoc($user)->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Doanh thu theo chuỗi')
            ->description('Trong kỳ đã chọn. Cửa hàng đặt thẳng dưới doanh nghiệp không thuộc chuỗi nào nên không có ở đây.')
            ->query(fn (): Builder => $this->truyVan())
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('doanh_thu')->orderBy('code'))
            ->paginated(false)
            ->stackedOnMobile()
            ->emptyStateHeading('Không có chuỗi nào trong đơn vị đã chọn')
            ->columns([
                TextColumn::make('name')->label('Chuỗi'),
                TextColumn::make('so_don')->label('Đơn bán')->alignEnd(),
                TextColumn::make('doanh_thu')->label('Doanh thu')->alignEnd()->formatStateUsing(fn (int|string $state): string => TienIch::tien($state, $this->tienTe())),
            ]);
    }

    /** @return Builder<OrgUnit> */
    private function truyVan(): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        $don = fn () => BaoCaoBanHang::donHoanThanh($this->loc())
            ->join('org_units as ch', 'ch.id', '=', 'don_hang.don_vi_id')
            ->whereIn('don_hang.don_vi_id', $this->donViTinhSo())
            ->whereColumn('ch._lft', '>', 'org_units._lft')
            ->whereColumn('ch._rgt', '<', 'org_units._rgt');

        return self::chuoiThayDuoc($user)
            ->whereExists(OrgUnit::query()->from('org_units as dv')->selectRaw('1')
                ->whereIn('dv.id', $this->donViTinhSo())
                ->whereColumn('dv._lft', '>=', 'org_units._lft')
                ->whereColumn('dv._rgt', '<=', 'org_units._rgt')
                ->toBase())
            ->select('org_units.*')
            ->addSelect([
                'so_don' => $don()->whereNull('don_hang.don_goc_id')->selectRaw('count(*)'),
                'doanh_thu' => $don()->selectRaw('coalesce(sum(don_hang.tong_tien), 0)'),
            ]);
    }

    /** @return Builder<OrgUnit> */
    private static function chuoiThayDuoc(User $user): Builder
    {
        return OrgUnit::queryVisibleTo($user)->where('org_units.type', OrgUnitType::Chain->value);
    }
}
