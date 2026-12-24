<?php

namespace App\Filament\Pages;

use App\Actions\ChonSanPham;
use App\Filament\Pages\Concerns\ChonCuaHang;
use App\Models\BienThe;
use App\Models\TonKho;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Quan ly dat muc ton toi thieu cho hang cua cua hang (KHO-10). O nhap chi giu nhap tren trang;
 * bam "Luu" moi ghi cac dong da sua qua App\Actions\ChonSanPham::datMucToiThieu.
 */
class MucTonToiThieu extends Page implements HasTable
{
    use ChonCuaHang, InteractsWithTable;

    protected static ?string $slug = 'muc-ton';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Hàng hóa';

    protected static ?string $navigationLabel = 'Mức tồn tối thiểu';

    protected static ?string $title = 'Mức tồn tối thiểu';

    /** @var array<int, mixed> Dong da sua chua luu: [bien_the_id => gia tri vua go]. */
    public array $muc = [];

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => TonKho::query()
                ->with('bienThe.sanPham')
                ->where('don_vi_id', (int) $this->cuaHangDangChon())
                // Cung dieu kien voi o "Het va sap het": hang ngung kinh doanh khong can muc.
                ->whereHas('bienThe', fn (Builder $q) => $q->where('dang_hoat_dong', true)
                    ->whereHas('sanPham', fn (Builder $q) => $q->where('dang_hoat_dong', true))))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy(BienThe::query()
                ->select('ma_hang')->whereColumn('bien_the.id', 'ton_kho.bien_the_id')))
            ->stackedOnMobile()
            ->emptyStateHeading(fn (): string => match (true) {
                self::cuaHang() === [] => 'Không có cửa hàng đang hoạt động trong phạm vi của bạn',
                $this->cuaHangDangChon() === null => 'Chọn cửa hàng để xem hàng',
                default => 'Không có mặt hàng nào',
            })
            ->emptyStateDescription(fn (): ?string => $this->cuaHangDangChon() === null
                ? null
                : 'Cửa hàng chỉ đặt được mức cho hàng đã đưa vào ở trang "Chọn hàng cho cửa hàng".')
            ->columns([
                TextColumn::make('bienThe.sanPham.ten')->label('Mặt hàng')
                    ->description(fn (TonKho $record): string => $record->bienThe->nhan())->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('bienThe', fn (Builder $q) => $q
                        ->where('ma_hang', 'like', '%'.$search.'%')
                        ->orWhereRelation('sanPham', 'ten', 'like', '%'.$search.'%'))),
                TextColumn::make('so_luong')->label('Còn')->alignEnd(),
                TextInputColumn::make('ton_toi_thieu')->label('Mức tối thiểu')
                    ->type('number')
                    ->inputMode('numeric')
                    ->extraInputAttributes(fn (TonKho $record): array => [
                        'min' => 0,
                        'max' => 1_000_000,
                        'aria-label' => 'Mức tồn tối thiểu của '.$record->bienThe->sanPham->ten.' '.$record->bienThe->nhan(),
                    ])
                    // Phai la chuoi: Filament dong bo lai bang chuoi, dua so vao thi lan dong bo dau ghi de o dang go do.
                    ->getStateUsing(fn (TonKho $record): string => (string) (array_key_exists($record->bien_the_id, $this->muc)
                        ? $this->muc[$record->bien_the_id]
                        : $record->ton_toi_thieu))
                    // Khong ghi ngay tung o: giu lai, go ve muc cu thi bo khoi nhap.
                    ->updateStateUsing(function (TonKho $record, mixed $state): mixed {
                        if ((string) $state === (string) $record->ton_toi_thieu) {
                            unset($this->muc[$record->bien_the_id]);
                        } else {
                            $this->muc[$record->bien_the_id] = $state;
                        }

                        return $state;
                    }),
                TextColumn::make('tinh_trang')->label('Tình trạng')->badge()
                    ->state(fn (TonKho $record): ?string => match (true) {
                        array_key_exists($record->bien_the_id, $this->muc) => self::hopLe($this->muc[$record->bien_the_id]) ? 'Chưa lưu' : 'Mức không hợp lệ',
                        $record->so_luong <= 0 => 'Hết hàng',
                        $record->so_luong <= $record->ton_toi_thieu => 'Sắp hết',
                        default => null,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Chưa lưu' => 'info',
                        'Sắp hết' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->headerActions([
                Action::make('luu')
                    ->label(fn (): string => $this->muc === [] ? 'Lưu' : 'Lưu '.count($this->muc).' dòng đã sửa')
                    ->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (): bool => $this->cuaHangDangChon() !== null)
                    // ChonSanPham tu mo giao dich co thu lai.
                    ->databaseTransaction(false)
                    ->action(fn () => $this->luu()),
            ]);
    }

    protected function doiCuaHang(): void
    {
        $this->muc = [];
        $this->resetPage();
    }

    private function luu(): void
    {
        // Nut khong khoa khi chua sua: o vua go xong chua kip gui ve thi nut khoa se nuot cu bam.
        if ($this->muc === []) {
            Notification::make()->warning()->title('Chưa sửa dòng nào.')->send();

            return;
        }

        try {
            $so = app(ChonSanPham::class)->datMucToiThieu(self::nguoi(), (int) $this->donVi, $this->muc);
        } catch (ValidationException $loi) {
            $sai = array_keys(array_filter($this->muc, fn (mixed $giaTri): bool => ! self::hopLe($giaTri)));

            Notification::make()->danger()->title($loi->getMessage())
                ->body($sai === [] ? null : 'Chưa lưu dòng nào. Sửa lại: '.BienThe::query()->with('sanPham')->findMany($sai)
                    ->map(fn (BienThe $bienThe): string => e($bienThe->sanPham->ten.' ('.$bienThe->ma_hang.')'))->join(', ').'.')
                ->send();

            return;
        }

        $this->muc = [];

        Notification::make()->success()
            ->title($so > 0 ? 'Đã lưu mức tồn tối thiểu của '.$so.' mặt hàng.' : 'Các mức này đã được lưu từ trước.')
            ->send();
    }

    /** Cung khoang voi ChonSanPham::datMucToiThieu, chi de gan nhan dong sai. */
    private static function hopLe(mixed $giaTri): bool
    {
        return filter_var($giaTri, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000]]) !== false;
    }
}
