<?php

namespace App\Filament\Resources\PhieuNhapHang;

use App\Actions\NhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\CreatePhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\EditPhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\ListPhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\ViewPhieuNhapHang;
use App\Filament\VietHoaChuDau;
use App\Models\BienThe;
use App\Models\ChiTietPhieuNhapHang;
use App\Models\NhaCungCap;
use App\Models\PhieuNhapHang;
use App\Models\SanPham;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Phieu nhap hang. Moi lan ghi di qua App\Actions\NhapHang; man hinh chi gom du lieu.
 */
class PhieuNhapHangResource extends Resource
{
    use VietHoaChuDau;

    public const GIO = 'Asia/Ho_Chi_Minh';

    private const MAU = ['ban_nhap' => 'gray', 'cho_duyet' => 'warning', 'hoan_thanh' => 'success', 'da_huy' => 'danger'];

    protected static ?string $model = PhieuNhapHang::class;

    protected static ?string $slug = 'phieu-nhap';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?int $navigationSort = -1;

    protected static ?string $navigationLabel = 'Phiếu nhập hàng';

    protected static ?string $modelLabel = 'phiếu nhập';

    protected static ?string $pluralModelLabel = 'phiếu nhập hàng';

    /**
     * Ranh gioi pham vi: danh sach va mo tung phieu deu di qua day.
     *
     * @return Builder<PhieuNhapHang>
     */
    public static function getEloquentQuery(): Builder
    {
        return PhieuNhapHang::query()->trongPhamVi(self::nguoi())->with(['donVi', 'nhaCungCap', 'nguoiTao']);
    }

    /** @return array<int, string> Cua hang va kho dang hoat dong trong pham vi dang lam viec. */
    public static function noiNhan(): array
    {
        return OrgUnit::queryVisibleTo(self::nguoi())
            ->whereIn('type', [OrgUnitType::Store, OrgUnitType::Warehouse])
            ->where('is_active', true)
            ->orderBy('_lft')
            ->pluck('name', 'id')
            ->all();
    }

    /** @return Builder<BienThe> */
    public static function hangDangBan(): Builder
    {
        return BienThe::query()->where('dang_hoat_dong', true)
            ->whereHas('sanPham', fn (Builder $q): Builder => $q->where('dang_hoat_dong', true));
    }

    public static function tenHang(BienThe $bienThe): string
    {
        return $bienThe->sanPham?->ten.' · '.$bienThe->nhan();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Phiếu')->columns(['default' => 1, 'md' => 3])->schema([
                Select::make('don_vi_id')
                    ->label('Nơi nhận hàng')
                    ->options(fn (): array => self::noiNhan())
                    ->default(function (): ?int {
                        $noi = self::noiNhan();
                        $dangO = self::nguoi()->activeUnit()?->id;

                        return isset($noi[$dangO]) ? $dangO : (count($noi) === 1 ? array_key_first($noi) : null);
                    })
                    ->required(),
                Select::make('nha_cung_cap_id')
                    ->label('Nhà cung cấp')
                    ->options(fn (): array => NhaCungCap::query()->where('dang_hoat_dong', true)->orderBy('ten')->pluck('ten', 'id')->all())
                    ->searchable()
                    ->required(),
                TextInput::make('ghi_chu')->label('Ghi chú')->maxLength(255),
            ]),
            Section::make('Hàng nhập')->schema([
                View::make('filament.resources.phieu-nhap-hang.quet'),
                Select::make('chon')
                    ->label('Có nhiều mặt hàng khớp, chọn một')
                    ->options(fn (CreatePhieuNhapHang|EditPhieuNhapHang $livewire): array => $livewire->ketQua)
                    ->visible(fn (CreatePhieuNhapHang|EditPhieuNhapHang $livewire): bool => $livewire->ketQua !== [])
                    ->dehydrated(false)
                    ->live()
                    ->afterStateUpdated(function (CreatePhieuNhapHang|EditPhieuNhapHang $livewire, int|string|null $state): void {
                        if (filled($state)) {
                            $livewire->chonHang((int) $state);
                        }
                    }),
                Repeater::make('dong')
                    ->hiddenLabel()
                    // Duoi 1024px ten chiem ca hang de o gia khong bi cat so.
                    ->columns(['default' => 2, 'md' => 3, 'xl' => 6])
                    ->schema([
                        Hidden::make('bien_the_id'),
                        // Textarea de ten dai tu xuong dong tren dien thoai.
                        Textarea::make('ten')->label('Mặt hàng')->rows(1)->autosize()->readOnly()->dehydrated(false)->columnSpan(['default' => 2, 'md' => 3]),
                        TextInput::make('so_luong')->label('Số lượng')->integer()->minValue(1)->maxValue(1_000_000)->required()->live(onBlur: true),
                        TextInput::make('gia_nhap')->label(fn (Get $get): string => 'Giá chưa thuế ('.TienIch::kyHieu(OrgUnit::tienTeCua((int) $get('../../don_vi_id'))).')')->integer()->maxValue(1_000_000_000)->required()->live(onBlur: true)
                            // O da bi de trong vi khong duoc xem gia: phai go lai, khong nhan 0.
                            ->minValue(fn (CreatePhieuNhapHang|EditPhieuNhapHang $livewire): int => self::cheGia($livewire) ? 1 : 0)
                            ->helperText(fn (CreatePhieuNhapHang|EditPhieuNhapHang $livewire): ?string => self::cheGia($livewire) ? 'Gõ theo hóa đơn nhà cung cấp.' : null),
                        Select::make('thue_suat')->label('Thuế suất')->options(SanPham::THUE_SUAT)->required()->selectablePlaceholder(false)->live(),
                    ])
                    ->default([])
                    ->addable(false)
                    ->reorderable(false),
                Section::make()->columns(['default' => 1, 'md' => 3])->schema([
                    TextEntry::make('tien_hang_xem')->label('Tiền hàng')->state(fn (Get $get): string => TienIch::tien(self::tamTinh($get('dong'))[0], OrgUnit::tienTeCua((int) $get('don_vi_id')))),
                    TextEntry::make('thue_xem')->label('Thuế GTGT')->state(fn (Get $get): string => TienIch::tien(self::tamTinh($get('dong'))[1], OrgUnit::tienTeCua((int) $get('don_vi_id')))),
                    TextEntry::make('tong_xem')->label('Tổng tiền')->weight('bold')->state(fn (Get $get): string => TienIch::tien(array_sum(self::tamTinh($get('dong'))), OrgUnit::tienTeCua((int) $get('don_vi_id')))),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có phiếu nhập nào')
            ->columns([
                TextColumn::make('id')->label('Phiếu')->prefix('#')->searchable(),
                TextColumn::make('created_at')->label('Lập lúc')->dateTime('d/m/Y H:i', self::GIO),
                TextColumn::make('nhaCungCap.ten')->label('Nhà cung cấp')->searchable()->wrap(),
                TextColumn::make('donVi.name')->label('Nơi nhận'),
                TextColumn::make('tong_tien')->label('Tổng tiền')->alignEnd()->formatStateUsing(fn (int $state, PhieuNhapHang $record): string => self::xemGia($record) ? TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id)) : '—'),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PhieuNhapHang::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(PhieuNhapHang::TRANG_THAI),
                SelectFilter::make('nha_cung_cap_id')->label('Nhà cung cấp')->relationship('nhaCungCap', 'ten')->searchable()->preload(),
            ])
            ->recordActions([
                ViewAction::make()->visible(fn (PhieuNhapHang $record): bool => ! self::suaDuoc($record)),
                EditAction::make()->visible(fn (PhieuNhapHang $record): bool => self::suaDuoc($record)),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $tien = fn (int|string $state, ViewPhieuNhapHang $livewire): string => TienIch::tien((int) $state, OrgUnit::tienTeCua((int) $livewire->getRecord()->getAttribute('don_vi_id')));
        $duocXem = fn (ViewPhieuNhapHang $livewire): bool => self::xemGia($livewire->getRecord());

        return $schema->columns(1)->components([
            Section::make('Phiếu')->columns(['default' => 2, 'md' => 4])->schema([
                TextEntry::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state): string => PhieuNhapHang::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
                TextEntry::make('donVi.name')->label('Nơi nhận'),
                TextEntry::make('nhaCungCap.ten')->label('Nhà cung cấp'),
                TextEntry::make('nguoiTao.name')->label('Người lập'),
                TextEntry::make('created_at')->label('Lập lúc')->dateTime('d/m/Y H:i', self::GIO),
                TextEntry::make('hoan_thanh_luc')->label('Nhập kho lúc')->dateTime('d/m/Y H:i', self::GIO)->placeholder('—'),
                TextEntry::make('ghi_chu')->label('Ghi chú')->placeholder('—'),
                TextEntry::make('tien_hang')->label('Tiền hàng')->state(fn (PhieuNhapHang $record): string => TienIch::tien($record->tong_tien - $record->tien_thue, OrgUnit::tienTeCua($record->don_vi_id)))->visible($duocXem),
                TextEntry::make('tien_thue')->label('Thuế GTGT')->formatStateUsing($tien)->visible($duocXem),
                TextEntry::make('tong_tien')->label('Tổng tiền')->formatStateUsing($tien)->weight('bold')->visible($duocXem),
            ]),
            Section::make('Hàng nhập')->schema([
                RepeatableEntry::make('chiTiet')->hiddenLabel()->columns(['default' => 2, 'md' => 6])->schema([
                    TextEntry::make('ten')->label('Mặt hàng')->columnSpan(['default' => 2, 'md' => 3])
                        ->state(fn (ChiTietPhieuNhapHang $record): string => self::tenHang($record->bienThe)),
                    TextEntry::make('so_luong')->label('Số lượng'),
                    TextEntry::make('gia_nhap')->label('Giá chưa thuế')->formatStateUsing($tien)->visible($duocXem),
                    TextEntry::make('thue_suat')->label('Thuế suất')->formatStateUsing(fn (string $state): string => SanPham::THUE_SUAT[$state] ?? $state),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhieuNhapHang::route('/'),
            'create' => CreatePhieuNhapHang::route('/create'),
            'view' => ViewPhieuNhapHang::route('/{record}'),
            'edit' => EditPhieuNhapHang::route('/{record}/edit'),
        ];
    }

    /** Gia cua phieu: nguoi co quyen xem gia von, hoac nguoi lap phieu. */
    public static function xemGia(Model $phieu): bool
    {
        return self::nguoi()->can('Xem:GiaVon') || (int) $phieu->getAttribute('nguoi_tao_id') === self::nguoi()->id;
    }

    private static function cheGia(CreatePhieuNhapHang|EditPhieuNhapHang $livewire): bool
    {
        return $livewire instanceof EditPhieuNhapHang && ! self::xemGia($livewire->getRecord());
    }

    public static function suaDuoc(PhieuNhapHang $phieu): bool
    {
        return $phieu->trang_thai === 'ban_nhap' && self::canEdit($phieu);
    }

    /** Dong phu duoi tieu de: phieu dang cho ai, hoac vi sao bi tra ve. */
    public static function ghiChuTrangThai(PhieuNhapHang $phieu): ?string
    {
        if ($phieu->trang_thai === 'cho_duyet') {
            return 'Chờ người có quyền duyệt. Hàng chưa vào kho.';
        }

        if ($phieu->trang_thai !== 'ban_nhap' || $phieu->ly_do_tu_choi === null) {
            return null;
        }

        return 'Bị từ chối bởi '.$phieu->nguoiDuyet?->name.' lúc '.$phieu->duyet_luc?->timezone(self::GIO)->format('d/m/Y H:i').': '.$phieu->ly_do_tu_choi;
    }

    /**
     * So xem truoc, chi de nhin: so luu do may chu tinh lai.
     *
     * @return array{int, int} tien hang, tien thue
     */
    public static function tamTinh(mixed $dong): array
    {
        $nhom = [];
        foreach (is_array($dong) ? $dong : [] as $d) {
            $ma = (string) ($d['thue_suat'] ?? '0');
            $nhom[$ma] = ($nhom[$ma] ?? 0) + (int) ($d['so_luong'] ?? 0) * (int) ($d['gia_nhap'] ?? 0);
        }

        return [(int) array_sum($nhom), NhapHang::tienThue($nhom)];
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
