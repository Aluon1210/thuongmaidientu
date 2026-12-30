<?php

namespace App\Filament\Resources\PhieuChuyenKho;

use App\Filament\Resources\PhieuChuyenKho\Pages\CreatePhieuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\Pages\EditPhieuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\Pages\ListPhieuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\Pages\ViewPhieuChuyenKho;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Filament\VietHoaChuDau;
use App\Models\BienThe;
use App\Models\ChiTietPhieuChuyenKho;
use App\Models\PhieuChuyenKho;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Phieu chuyen kho (KHO-06). Moi lan ghi di qua App\Actions\ChuyenKho; man hinh khong hien gia von.
 */
class PhieuChuyenKhoResource extends Resource
{
    use VietHoaChuDau;

    public const GIO = 'Asia/Ho_Chi_Minh';

    private const MAU = ['ban_nhap' => 'gray', 'cho_duyet' => 'warning', 'dang_chuyen' => 'info', 'da_nhan' => 'success', 'da_huy' => 'danger'];

    public const CAU_NHAN_THIEU = 'Nhận theo số trên phiếu. Hàng thiếu thì kiểm kê ở nơi nhận.';

    protected static ?string $model = PhieuChuyenKho::class;

    protected static ?string $slug = 'phieu-chuyen-kho';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?int $navigationSort = -1;

    protected static ?string $navigationLabel = 'Chuyển kho';

    protected static ?string $modelLabel = 'phiếu chuyển kho';

    protected static ?string $pluralModelLabel = 'phiếu chuyển kho';

    /**
     * Ranh gioi pham vi: danh sach va mo tung phieu deu di qua day.
     *
     * @return Builder<PhieuChuyenKho>
     */
    public static function getEloquentQuery(): Builder
    {
        return PhieuChuyenKho::query()->trongPhamVi(self::nguoi())->with(['tuDonVi', 'denDonVi', 'nguoiTao']);
    }

    /**
     * Moi cua hang, kho cung chuoi voi noi gui, them noi trong pham vi nguoi lap.
     *
     * @return array<int, string>
     */
    public static function noiNhan(int $tuId): array
    {
        $tu = OrgUnit::query()->find($tuId);

        if ($tu === null) {
            return [];
        }

        $chuoi = OrgUnit::query()->where('type', OrgUnitType::Chain)
            ->where('_lft', '<=', $tu->_lft)->where('_rgt', '>=', $tu->_rgt)->first();

        return OrgUnit::query()
            ->whereIn('type', [OrgUnitType::Store, OrgUnitType::Warehouse])
            ->where('is_active', true)
            ->where('quoc_gia_id', $tu->quoc_gia_id)
            ->whereKeyNot($tu->id)
            ->where(fn (Builder $q): Builder => $q
                ->whereIn('id', OrgUnit::queryVisibleTo(self::nguoi())->select('id'))
                ->when($chuoi, fn (Builder $q) => $q->orWhereBetween('_lft', [$chuoi?->_lft, $chuoi?->_rgt])))
            ->orderBy('_lft')
            ->pluck('name', 'id')
            ->all();
    }

    /** @return array<int, string> Ca hang ngung ban: van phai rut duoc hang con ton. */
    public static function timHang(string $tu): array
    {
        return BienThe::query()->with('sanPham')
            ->where(fn (Builder $q): Builder => $q
                ->where('ma_hang', 'like', "%{$tu}%")
                ->orWhere('ma_vach', $tu)
                ->orWhereHas('sanPham', fn (Builder $sp): Builder => $sp->where('ten', 'like', "%{$tu}%")))
            ->orderBy('id')
            ->limit(30)
            ->get()
            ->mapWithKeys(fn (BienThe $b): array => [$b->id => self::tenHang($b)])
            ->all();
    }

    public static function tenHang(BienThe $bienThe): string
    {
        return PhieuNhapHangResource::tenHang($bienThe).($bienThe->dang_hoat_dong ? '' : ' · ngừng bán');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Phiếu')->columns(['default' => 1, 'md' => 3])->schema([
                Select::make('tu_don_vi_id')
                    ->label('Nơi gửi')
                    ->options(fn (): array => PhieuNhapHangResource::noiNhan())
                    ->required()
                    ->live()
                    // Giu noi nhan da chon (vd dien san tu bang tong quan) neu van gui toi duoc.
                    ->afterStateUpdated(fn (Get $get, Set $set) => array_key_exists((int) $get('den_don_vi_id'), self::noiNhan((int) $get('tu_don_vi_id')))
                        ? null
                        : $set('den_don_vi_id', null)),
                Select::make('den_don_vi_id')
                    ->label('Nơi nhận')
                    ->placeholder('Chọn nơi gửi trước')
                    ->options(fn (Get $get): array => self::noiNhan((int) $get('tu_don_vi_id')))
                    ->required(),
                TextInput::make('ghi_chu')->label('Ghi chú')->maxLength(255),
            ]),
            Section::make('Hàng chuyển')->schema([
                Repeater::make('dong')
                    ->hiddenLabel()
                    ->columns(['default' => 1, 'md' => 4])
                    ->schema([
                        Select::make('bien_the_id')
                            ->label('Mặt hàng')
                            ->searchable()
                            ->searchPrompt('Gõ tên, mã hàng hoặc mã vạch')
                            ->getSearchResultsUsing(fn (string $search): array => self::timHang($search))
                            ->getOptionLabelUsing(function (mixed $value): ?string {
                                $bienThe = BienThe::query()->with('sanPham')->whereKey($value)->first();

                                return $bienThe === null ? null : self::tenHang($bienThe);
                            })
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 3]),
                        TextInput::make('so_luong')->label('Số lượng')->integer()->minValue(1)->maxValue(1_000_000)->required(),
                    ])
                    ->addActionLabel('Thêm mặt hàng')
                    ->reorderable(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có phiếu chuyển kho nào')
            ->columns([
                TextColumn::make('id')->label('Phiếu')->prefix('#')->searchable(),
                TextColumn::make('created_at')->label('Lập lúc')->dateTime('d/m/Y H:i', self::GIO),
                TextColumn::make('tuDonVi.name')->label('Nơi gửi')->wrap(),
                TextColumn::make('denDonVi.name')->label('Nơi nhận')->wrap(),
                TextColumn::make('nguoiTao.name')->label('Người lập'),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PhieuChuyenKho::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(PhieuChuyenKho::TRANG_THAI),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(fn (PhieuChuyenKho $record): bool => self::suaDuoc($record)),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $luc = fn (string $ten, string $nhan): TextEntry => TextEntry::make($ten)->label($nhan)->dateTime('d/m/Y H:i', self::GIO)->placeholder('—');
        $daDuyet = fn (PhieuChuyenKho $record): bool => in_array($record->trang_thai, ['dang_chuyen', 'da_nhan'], true);

        return $schema->columns(1)->components([
            Section::make('Phiếu')->columns(['default' => 2, 'md' => 4])->schema([
                TextEntry::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state): string => PhieuChuyenKho::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
                TextEntry::make('tuDonVi.name')->label('Nơi gửi'),
                TextEntry::make('denDonVi.name')->label('Nơi nhận'),
                TextEntry::make('ghi_chu')->label('Ghi chú')->placeholder('—'),
                TextEntry::make('nguoiTao.name')->label('Người lập'),
                $luc('created_at', 'Lập lúc'),
                TextEntry::make('nguoiDuyet.name')->label('Người duyệt')->visible($daDuyet),
                $luc('xuat_luc', 'Xuất kho lúc')->visible($daDuyet),
                TextEntry::make('nguoiNhan.name')->label('Người nhận')->placeholder('—')->visible($daDuyet),
                $luc('nhan_luc', 'Nhận lúc')->visible($daDuyet),
            ]),
            Section::make('Hàng chuyển')->description(self::CAU_NHAN_THIEU)->schema([
                RepeatableEntry::make('chiTiet')->hiddenLabel()->columns(['default' => 2, 'md' => 4])->schema([
                    TextEntry::make('ten')->label('Mặt hàng')->columnSpan(['default' => 2, 'md' => 3])
                        ->state(fn (ChiTietPhieuChuyenKho $record): string => self::tenHang($record->bienThe)),
                    TextEntry::make('so_luong')->label('Số lượng'),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhieuChuyenKho::route('/'),
            'create' => CreatePhieuChuyenKho::route('/create'),
            'view' => ViewPhieuChuyenKho::route('/{record}'),
            'edit' => EditPhieuChuyenKho::route('/{record}/edit'),
        ];
    }

    /** Chi nguoi lap sua duoc; kiem rieng vi chu vuot qua quy tac phan quyen. */
    public static function suaDuoc(PhieuChuyenKho $phieu): bool
    {
        return $phieu->nguoi_tao_id === self::nguoi()->id && $phieu->trang_thai === 'ban_nhap' && self::canEdit($phieu);
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
