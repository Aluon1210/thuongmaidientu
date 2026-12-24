<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Models\OrgUnit;
use App\Support\NhacKiemKe;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Cua hang trong pham vi chua kiem ke nua thang nay (KHO-12).
 */
class ChuaKiemKe extends TableWidget
{
    use ThuocTongQuan {
        canView as coQuyenXem;
    }

    private const KHOI = 'chua_kiem_ke';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Auth::user();

        // Nguoi chi o kho thi khong co cua hang nao de theo doi.
        return $user !== null && self::coQuyenXem()
            && OrgUnit::queryVisibleTo($user)->where('type', 'store')->where('is_active', true)->exists();
    }

    public function updatedPageFilters(): void
    {
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        [$dau, $cuoi] = NhacKiemKe::ky();

        return $table
            ->heading('Cửa hàng chưa kiểm kê')
            ->description('Kỳ '.$dau->format('d/m').' – '.$cuoi->subDay()->format('d/m').'. Đã làm nghĩa là phiếu đã gửi duyệt hoặc hoàn thành.')
            ->query(fn (): Builder => NhacKiemKe::chuaKiemKe(OrgUnit::query()->whereIn('org_units.id', $this->donViTinhSo())))
            ->defaultSort('code')
            ->paginated([10])
            ->stackedOnMobile()
            ->emptyStateHeading('Cửa hàng nào cũng đã kiểm kê kỳ này')
            ->columns([
                TextColumn::make('name')->label('Cửa hàng')->wrap(),
                TextColumn::make('ky_truoc')->label('Kỳ trước')->badge()
                    ->state(fn (OrgUnit $record): string => in_array($record->id, $this->boKyTruoc(), true) ? 'Chưa làm' : 'Đã làm')
                    ->color(fn (string $state): string => $state === 'Chưa làm' ? 'danger' : 'success'),
            ]);
    }

    /** @return list<int> cua hang cung chua lam ky truoc */
    private function boKyTruoc(): array
    {
        return once(fn (): array => NhacKiemKe::chuaKiemKe(OrgUnit::query(), 1)->pluck('org_units.id')->all());
    }
}
