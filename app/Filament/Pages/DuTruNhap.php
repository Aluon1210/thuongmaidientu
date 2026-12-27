<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ChonCuaHang;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Models\BienThe;
use App\Modules\Kho\Support\DuTruNhap as TinhDuTru;
use App\Modules\Nen\Settings\BusinessSettings;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Du tru nhap hang cua cua hang dang chon (KHO-16). So da sua chi nam tren trang; nut lap phieu chi
 * dien san man hinh tao phieu chuyen kho, khong ghi gi.
 */
class DuTruNhap extends Page implements HasTable
{
    use ChonCuaHang {
        mount as chonCuaHangMacDinh;
    }
    use InteractsWithTable;

    /** Khoa phien dang nhap chua dong dien san cho trang tao phieu chuyen kho. */
    public const PHIEN = 'du_tru_nhap';

    protected static ?string $slug = 'du-tru-nhap';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?string $navigationLabel = 'Dự trù nhập hàng';

    protected static ?string $title = 'Dự trù nhập hàng';

    /** @var array<int, mixed> So nguoi dung sua: [bien_the_id => gia tri vua go]. */
    public array $so = [];

    public function mount(): void
    {
        $this->chonCuaHangMacDinh();

        // ?cua_hang= mo thang mot cua hang: ngoai pham vi thi chan han.
        $cuaHang = request()->query('cua_hang');
        if ($cuaHang !== null) {
            abort_unless(is_string($cuaHang) && isset(self::cuaHang()[$cuaHang]), 403);
            $this->donVi = (int) $cuaHang;
        }
    }

    public function getSubheading(): string
    {
        $caiDat = app(BusinessSettings::class);

        return "Đủ bán {$caiDat->so_ngay_du_ban} ngày, theo sức bán bình quân {$caiDat->so_ngay_tinh_binh_quan} ngày gần nhất và mức tồn tối thiểu.";
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->cacDong())
            ->paginated(false)
            ->stackedOnMobile()
            ->emptyStateHeading(fn (): string => match (true) {
                self::cuaHang() === [] => 'Không có cửa hàng đang hoạt động trong phạm vi của bạn',
                $this->cuaHangDangChon() === null => 'Chọn cửa hàng để xem dự trù',
                default => 'Chưa có mặt hàng nào cần nhập thêm',
            })
            ->columns([
                TextColumn::make('ten')->label('Mặt hàng')->wrap()
                    ->description(fn (array $record): string => $record['nhan']),
                TextColumn::make('ban_binh_quan')->label('Bán mỗi ngày')->alignEnd()->numeric(maxDecimalPlaces: 2, locale: 'vi'),
                TextColumn::make('ton')->label('Còn')->alignEnd(),
                TextColumn::make('dang_ve')->label('Đang về')->alignEnd(),
                TextInputColumn::make('so_nhap')->label('Số cần nhập')
                    ->type('number')
                    ->inputMode('numeric')
                    ->extraInputAttributes(fn (array $record): array => [
                        'min' => 1,
                        'max' => 1_000_000,
                        'aria-label' => 'Số cần nhập của '.$record['ten'].' '.$record['nhan'],
                    ])
                    // Phai la chuoi, xem MucTonToiThieu.
                    ->getStateUsing(fn (array $record): string => (string) ($this->so[$record['id']] ?? $record['de_xuat']))
                    ->updateStateUsing(fn (array $record, mixed $state): mixed => $this->so[$record['id']] = $state),
            ])
            ->toolbarActions([
                BulkAction::make('lapPhieu')
                    ->label('Lập phiếu chuyển kho')
                    ->icon(Heroicon::OutlinedTruck)
                    ->visible(fn (): bool => PhieuChuyenKhoResource::canCreate())
                    ->action(fn (Collection $records) => $this->lapPhieu($records)),
            ]);
    }

    protected function doiCuaHang(): void
    {
        $this->so = [];
        $this->deselectAllTableRecords();
    }

    /** @return array<int, array<string, mixed>> */
    private function cacDong(): array
    {
        $cuaHang = $this->cuaHangDangChon();
        if ($cuaHang === null) {
            return [];
        }

        $dong = TinhDuTru::cho($cuaHang);
        $hang = BienThe::query()->with('sanPham')->findMany(array_keys($dong))->keyBy('id');

        foreach ($dong as $id => &$d) {
            $d += ['id' => $id, 'ten' => $hang[$id]->sanPham->ten, 'nhan' => $hang[$id]->nhan()];
        }

        return $dong;
    }

    /** @param Collection<int, array<string, mixed>> $chon */
    private function lapPhieu(Collection $chon): void
    {
        $cuaHang = $this->cuaHangDangChon();
        if ($cuaHang === null || $chon->isEmpty()) {
            return;
        }

        $dong = [];
        foreach ($chon as $d) {
            $so = filter_var($this->so[$d['id']] ?? $d['de_xuat'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1_000_000]]);
            if ($so === false) {
                Notification::make()->danger()->title('Số cần nhập là số nguyên từ 1 đến 1.000.000.')
                    ->body('Sửa lại: '.e($d['ten'].' '.$d['nhan']))->send();

                return;
            }
            $dong[] = ['bien_the_id' => $d['id'], 'so_luong' => $so];
        }

        // ChuyenKho::luu nhan toi da 500 dong mot phieu.
        if (count($dong) > 500) {
            Notification::make()->danger()->title('Một phiếu tối đa 500 mặt hàng, hãy chọn ít lại.')->send();

            return;
        }

        session()->put(self::PHIEN, ['den_don_vi_id' => $cuaHang, 'dong' => $dong]);
        $this->redirect(PhieuChuyenKhoResource::getUrl('create', ['du_tru' => 1]));
    }
}
