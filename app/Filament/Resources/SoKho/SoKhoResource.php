<?php

namespace App\Filament\Resources\SoKho;

use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Filament\Resources\PhieuKiemKe\PhieuKiemKeResource;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Filament\Resources\SoKho\Pages\ListSoKho;
use App\Filament\Resources\SoKho\Widgets\TonLechSoKho;
use App\Filament\VietHoaChuDau;
use App\Models\BienDongKho;
use App\Models\SanPham;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * So kho (bien_dong_kho): chi xem. Dong moi chi do App\Actions\GhiKho ghi.
 */
class SoKhoResource extends Resource
{
    use VietHoaChuDau;

    public const GIO = 'Asia/Ho_Chi_Minh';

    /** Nhan cua loai_chung_tu. */
    public const CHUNG_TU = [
        'don_hang' => 'Đơn hàng',
        'phieu_nhap_hang' => 'Phiếu nhập',
        'phieu_kiem_ke' => 'Phiếu kiểm kê',
        'phieu_chuyen_kho' => 'Phiếu chuyển kho',
    ];

    protected static ?string $model = BienDongKho::class;

    protected static ?string $slug = 'so-kho';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?string $navigationLabel = 'Sổ kho';

    protected static ?string $modelLabel = 'dòng sổ kho';

    protected static ?string $pluralModelLabel = 'sổ kho';

    /**
     * Ranh gioi pham vi cua danh sach.
     *
     * @return Builder<BienDongKho>
     */
    public static function getEloquentQuery(): Builder
    {
        return BienDongKho::query()->trongPhamVi(self::nguoi())->with(['donVi', 'bienThe.sanPham', 'nguoiThucHien', 'donHang.donVi', 'phieuNhapHang.donVi', 'phieuKiemKe.donVi', 'phieuChuyenKho.tuDonVi', 'phieuChuyenKho.denDonVi']);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Dong so chi them, nen id theo dung thu tu ghi.
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có dòng sổ kho nào')
            ->columns([
                TextColumn::make('created_at')->label('Lúc ghi')->dateTime('d/m/Y H:i', self::GIO),
                TextColumn::make('donVi.name')->label('Nơi')->wrap(),
                TextColumn::make('bienThe.sanPham.ten')->label('Mặt hàng')
                    ->description(fn (BienDongKho $record): string => $record->bienThe->nhan())->wrap()
                    ->extraHeaderAttributes(['style' => 'min-width: 11rem']),
                TextColumn::make('so_luong')->label('Số lượng')->alignEnd()
                    ->formatStateUsing(fn (int $state): string => ($state > 0 ? '+' : '').number_format($state, 0, ',', '.'))
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('ton_sau')->label('Tồn sau')->alignEnd()->numeric(0, ',', '.'),
                TextColumn::make('gia_von')->label('Giá vốn')->alignEnd()->visibleFrom('xl')
                    ->visible(fn (): bool => self::nguoi()->can('Xem:GiaVon'))
                    ->formatStateUsing(fn (int $state, BienDongKho $record): string => TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id))),
                TextColumn::make('chung_tu')->label('Chứng từ')
                    ->state(fn (BienDongKho $record): string => $record->loai_chung_tu === 'don_hang'
                        ? 'Đơn '.TienIch::ma($record->chung_tu_id)
                        : (self::CHUNG_TU[$record->loai_chung_tu] ?? $record->loai_chung_tu).' #'.$record->chung_tu_id)
                    // Loai chua co man hinh hoac khong duoc xem thi chi la chu.
                    ->url(fn (BienDongKho $record): ?string => self::duongDanChungTu($record))
                    ->color(fn (BienDongKho $record): ?string => self::duongDanChungTu($record) === null ? null : 'primary'),
                TextColumn::make('nguoiThucHien.name')->label('Người làm')->placeholder('—')->wrap()->visibleFrom('xl'),
            ])
            ->filters([
                SelectFilter::make('don_vi_id')
                    ->label('Cửa hàng, kho')
                    // Ke ca don vi da ngung hoat dong: lich su van con.
                    ->options(fn (): array => OrgUnit::treeOptions(self::nguoi(), fn (OrgUnit $u): bool => in_array($u->type, [OrgUnitType::Store, OrgUnitType::Warehouse], true))),
                SelectFilter::make('san_pham')
                    ->label('Sản phẩm')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => SanPham::query()
                        ->where('ten', 'like', '%'.$search.'%')->orderBy('ten')->limit(50)->pluck('ten', 'id')->all())
                    ->getOptionLabelUsing(fn (mixed $value): ?string => SanPham::query()->whereKey($value)->value('ten'))
                    ->indicateUsing(function (array $state): array {
                        $ten = filled($state['value'] ?? null) ? SanPham::query()->whereKey($state['value'])->value('ten') : null;

                        return $ten === null ? [] : ['Sản phẩm: '.$ten];
                    })
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, mixed $id): Builder => $q->whereRelation('bienThe', 'san_pham_id', $id),
                    )),
                Filter::make('ngay')
                    ->schema([
                        DatePicker::make('tu')->label('Từ ngày'),
                        DatePicker::make('den')->label('Đến ngày'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(self::dauNgay($data['tu'] ?? null), fn (Builder $q, Carbon $luc): Builder => $q->where('created_at', '>=', $luc->utc()))
                        ->when(self::dauNgay($data['den'] ?? null), fn (Builder $q, Carbon $luc): Builder => $q->where('created_at', '<', $luc->addDay()->utc())))
                    ->indicateUsing(fn (array $state): array => array_values(array_filter([
                        ($tu = self::dauNgay($state['tu'] ?? null)) ? 'Từ '.$tu->format('d/m/Y') : null,
                        ($den = self::dauNgay($state['den'] ?? null)) ? 'Đến '.$den->format('d/m/Y') : null,
                    ]))),
            ]);
    }

    public static function getWidgets(): array
    {
        return [TonLechSoKho::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListSoKho::route('/')];
    }

    /** Null khi loai chung tu chua co man hinh hoac nguoi xem khong duoc mo chung tu do. */
    private static function duongDanChungTu(BienDongKho $dong): ?string
    {
        [$manHinh, $chungTu] = match ($dong->loai_chung_tu) {
            // Man hinh don chi co don truc tuyen.
            'don_hang' => [DonHangResource::class, $dong->donHang?->kenh === 'truc_tuyen' ? $dong->donHang : null],
            'phieu_nhap_hang' => [PhieuNhapHangResource::class, $dong->phieuNhapHang],
            'phieu_kiem_ke' => [PhieuKiemKeResource::class, $dong->phieuKiemKe],
            'phieu_chuyen_kho' => [PhieuChuyenKhoResource::class, $dong->phieuChuyenKho],
            default => [null, null],
        };

        return $chungTu !== null && $manHinh::canViewAny() && $manHinh::canView($chungTu)
            ? $manHinh::getUrl('view', ['record' => $chungTu])
            : null;
    }

    /** 0 gio Viet Nam cua ngay da chon; bo qua gia tri sai (bo loc nam tren duong dan, sua tay duoc). */
    private static function dauNgay(mixed $ngay): ?Carbon
    {
        return blank($ngay) ? null : rescue(fn (): Carbon => Carbon::parse($ngay, self::GIO)->startOfDay(), report: false);
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
