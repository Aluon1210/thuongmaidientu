<?php

namespace App\Filament\Pages;

use App\Actions\ChonSanPham;
use App\Filament\Pages\Concerns\ChonCuaHang;
use App\Models\BienThe;
use App\Models\SanPham;
use App\Models\TonKho;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Quan ly chon hang tu danh muc chung vao cua hang (KHO-09). Ghi qua App\Actions\ChonSanPham; khong tao, sua san pham.
 * Quyen ChonHang:SanPham khai o custom_permissions, trang nay khong co quyen trang rieng.
 */
class ChonHang extends Page implements HasTable
{
    use ChonCuaHang, InteractsWithTable;

    protected static ?string $slug = 'chon-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Hàng hóa';

    protected static ?string $navigationLabel = 'Chọn hàng cho cửa hàng';

    protected static ?string $title = 'Chọn hàng cho cửa hàng';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ChonSanPham::chonDuoc()
                ->with('sanPham')
                ->addSelect(['da_co' => TonKho::query()->selectRaw('1')
                    ->whereColumn('bien_the_id', 'bien_the.id')
                    ->where('don_vi_id', (int) $this->cuaHangDangChon())])
                ->when($this->cuaHangDangChon() === null, fn (Builder $q): Builder => $q->whereRaw('1 = 0')))
            ->defaultSort('ma_hang')
            ->stackedOnMobile()
            ->emptyStateHeading(fn (): string => match (true) {
                self::cuaHang() === [] => 'Không có cửa hàng đang hoạt động trong phạm vi của bạn',
                $this->cuaHangDangChon() === null => 'Chọn cửa hàng để xem danh mục',
                default => 'Không có mặt hàng nào',
            })
            ->columns([
                TextColumn::make('sanPham.ten')->label('Mặt hàng')
                    ->description(fn (BienThe $record): string => $record->nhan())->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $q) => $q
                        ->where('ma_hang', 'like', '%'.$search.'%')
                        ->orWhereRelation('sanPham', 'ten', 'like', '%'.$search.'%'))),
                TextColumn::make('gia_ban')->label('Giá bán')->alignEnd()->formatStateUsing(fn (int $state): string => DonCuaKhach::tien($state)),
                TextColumn::make('tinh_trang')->label('Tình trạng')->badge()
                    ->state(fn (BienThe $record): string => $record->getAttribute('da_co') ? 'Đã chọn' : 'Chưa chọn')
                    ->color(fn (string $state): string => $state === 'Đã chọn' ? 'success' : 'gray'),
            ])
            ->checkIfRecordIsSelectableUsing(fn (BienThe $record): bool => ! $record->getAttribute('da_co'))
            ->maxSelectableRecords(500)
            ->toolbarActions([
                BulkAction::make('chon')
                    ->label('Đưa vào cửa hàng')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->requiresConfirmation()
                    ->modalHeading('Đưa hàng vào cửa hàng')
                    ->modalDescription(fn (Collection $records): string => 'Đưa '.$records->count().' mặt hàng vào '
                        .(self::cuaHang()[$this->donVi] ?? 'cửa hàng').'. Đưa vào rồi chưa bỏ ra được.')
                    ->modalSubmitActionLabel('Đưa vào')
                    // ChonSanPham tu mo giao dich co thu lai.
                    ->databaseTransaction(false)
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        try {
                            $so = app(ChonSanPham::class)->handle(self::nguoi(), (int) $this->donVi, $records->modelKeys());
                        } catch (ValidationException $loi) {
                            Notification::make()->danger()->title($loi->getMessage())->send();

                            return;
                        }

                        Notification::make()->success()
                            ->title($so > 0 ? 'Đã đưa '.$so.' mặt hàng vào cửa hàng.' : 'Các mặt hàng này đã có ở cửa hàng.')
                            ->send();
                    }),
            ]);
    }
}
