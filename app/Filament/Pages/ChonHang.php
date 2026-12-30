<?php

namespace App\Filament\Pages;

use App\Actions\ChonSanPham;
use App\Filament\Pages\Concerns\ChonCuaHang;
use App\Models\BienThe;
use App\Models\GiaBanTheoNuoc;
use App\Models\SanPham;
use App\Models\TonKho;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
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
    use ChonCuaHang {
        content as private noiDungChung;
        doiCuaHang as private doiCuaHangChung;
    }
    use InteractsWithTable;

    /** O tim nhanh; luon trong lai sau khi them. */
    public ?int $themNhanh = null;

    protected static ?string $slug = 'chon-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Hàng hóa';

    protected static ?string $navigationLabel = 'Chọn hàng cho cửa hàng';

    protected static ?string $title = 'Chọn hàng cho cửa hàng';

    public function content(Schema $schema): Schema
    {
        [$cuaHang, $bang] = $this->noiDungChung($schema)->getComponents(withHidden: true);

        return $schema->components([
            $cuaHang,
            Select::make('themNhanh')
                ->label('Thêm nhanh một mặt hàng')
                ->placeholder('Gõ tên, mã hàng hoặc mã vạch')
                ->searchable()
                ->searchPrompt('Gõ tên, mã hàng hoặc mã vạch')
                ->noSearchResultsMessage('Không có mặt hàng nào cửa hàng chưa bán khớp chữ gõ')
                ->getSearchResultsUsing(fn (string $search): array => $this->timHang($search))
                ->visible(fn (): bool => $this->cuaHangDangChon() !== null)
                ->live()
                ->afterStateUpdated(fn (mixed $state) => $this->themNhanhVaoCuaHang($state)),
            $bang,
        ]);
    }

    protected function doiCuaHang(): void
    {
        $this->themNhanh = null;
        $this->doiCuaHangChung();
    }

    /**
     * Mat hang dang ban, san pham da dang va cua hang chua co; toi da 20 dong.
     *
     * @return array<int, string>
     */
    public function timHang(string $tu): array
    {
        abort_unless(self::canAccess(), 403);

        $donVi = $this->cuaHangDangChon();
        $tu = trim($tu);

        if ($donVi === null || $tu === '') {
            return [];
        }

        $nhuTen = '%'.addcslashes($tu, '%_\\').'%';

        return ChonSanPham::chonDuoc()
            ->with('sanPham')
            ->whereHas('sanPham', fn (Builder $q) => $q->where('trang_thai', 'da_dang')->where('dang_luc', '<=', now()))
            ->whereNotIn('id', TonKho::query()->select('bien_the_id')->where('don_vi_id', $donVi))
            ->where(fn (Builder $q) => $q
                ->where('ma_hang', 'like', $nhuTen)
                ->orWhere('ma_vach', $tu)
                ->orWhereRelation('sanPham', 'ten', 'like', $nhuTen))
            ->orderBy('ma_hang')
            ->limit(20)
            ->get()
            ->mapWithKeys(fn (BienThe $b): array => [$b->id => $b->sanPham->ten.' · '.$b->nhan()])
            ->all();
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('30s')
            ->query(fn (): Builder => ChonSanPham::chonDuoc()
                ->with('sanPham')
                ->addSelect(['da_co' => TonKho::query()->selectRaw('1')
                    ->whereColumn('bien_the_id', 'bien_the.id')
                    ->where('don_vi_id', (int) $this->cuaHangDangChon()),
                    'gia_tai_cua_hang' => GiaBanTheoNuoc::query()->select('gia_ban')
                        ->whereColumn('bien_the_id', 'bien_the.id')
                        ->where('quoc_gia_id', OrgUnit::query()->select('quoc_gia_id')->whereKey((int) $this->cuaHangDangChon()))])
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
                TextColumn::make('gia_tai_cua_hang')->label('Giá bán')->alignEnd()->placeholder('Chưa có giá')
                    ->formatStateUsing(fn (int|string $state): string => TienIch::tien($state, OrgUnit::tienTeCua((int) $this->cuaHangDangChon()))),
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
                    ->action(fn (Collection $records) => $this->duaVaoCuaHang($records->modelKeys())),
            ]);
    }

    private function themNhanhVaoCuaHang(mixed $bienThe): void
    {
        $this->themNhanh = null;

        if (filled($bienThe)) {
            $this->duaVaoCuaHang([(int) $bienThe]);
        }
    }

    /** @param  array<int, int>  $bienThe */
    private function duaVaoCuaHang(array $bienThe): void
    {
        try {
            $so = app(ChonSanPham::class)->handle(self::nguoi(), (int) $this->donVi, $bienThe);
        } catch (ValidationException $loi) {
            Notification::make()->danger()->title($loi->getMessage())->send();

            return;
        }

        Notification::make()->success()
            ->title($so > 0 ? 'Đã đưa '.$so.' mặt hàng vào cửa hàng.' : 'Các mặt hàng này đã có ở cửa hàng.')
            ->send();
    }
}
