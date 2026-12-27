<?php

namespace App\Modules\DonTrucTuyen\Filament\Resources\DonHang;

use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ListDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ViewDonHang;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Don dat tren trang web (thiet ke: man-hinh-don-truc-tuyen). Chi xem va xu ly, khong tao sua xoa.
 */
class DonHangResource extends Resource
{
    public const GIO = 'Asia/Ho_Chi_Minh';

    private const MAU = ['cho_xac_nhan' => 'warning', 'dang_giao' => 'info', 'hoan_thanh' => 'success', 'giao_that_bai' => 'danger'];

    protected static ?string $model = DonHang::class;

    protected static ?string $slug = 'don-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Đơn trực tuyến';

    protected static ?string $modelLabel = 'đơn trực tuyến';

    protected static ?string $pluralModelLabel = 'đơn trực tuyến';

    /**
     * Ranh gioi pham vi: danh sach, chi tiet va so don cho deu di qua day.
     *
     * @return Builder<DonHang>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return DonHang::query()->trucTuyenThayDuoc($user)->with(['donVi', 'nguoiGiao']);
    }

    public static function getNavigationBadge(): ?string
    {
        $cho = static::getEloquentQuery()->where('trang_thai', 'cho_xac_nhan')->count();

        return $cho === 0 ? null : (string) $cho;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Đơn chờ xác nhận';
    }

    public static function table(Table $table): Table
    {
        return $table
            // The cho xac nhan: cu nhat truoc; cac the khac: moi nhat truoc.
            ->defaultSort(fn (Builder $query, ListDonHang $livewire): Builder => $query->orderBy('id', $livewire->activeTab === 'cho' ? 'asc' : 'desc'))
            ->poll('30s')
            // Man hinh hep: moi don thanh mot the, khong phai cuon ngang de thay trang thai.
            ->stackedOnMobile()
            // Tim ca cum: "0912 345 678" la mot so, khong phai ba tu.
            ->splitSearchTerms(false)
            ->emptyStateHeading('Chưa có đơn nào')
            ->columns([
                TextColumn::make('id')
                    ->label('Mã đơn')
                    ->formatStateUsing(fn (int $state): string => TienIch::ma($state))
                    // Tim theo ma don (DH000123) hoac so dien thoai nguoi nhan.
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $so = (int) preg_replace('/\D/', '', $search);

                        return $query->where(fn (Builder $q) => $q
                            ->where('so_dien_thoai_nhan', 'like', '%'.SoDienThoai::chuanHoa($search).'%')
                            ->when($so > 0, fn (Builder $q) => $q->orWhere('id', $so)));
                    }),
                TextColumn::make('created_at')->label('Đặt lúc')->dateTime('d/m/Y H:i', self::GIO)->visibleFrom('md'),
                TextColumn::make('ten_nguoi_nhan')->label('Người nhận')->description(fn (DonHang $record): ?string => $record->getAttribute('so_dien_thoai_nhan'))->wrap(),
                TextColumn::make('tong_tien')->label('Tổng tiền')->alignEnd()->formatStateUsing(fn (int $state): string => TienIch::tien($state)),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => DonCuaKhach::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
                TextColumn::make('nguoiGiao.name')->label('Người giao')->placeholder('—')->visibleFrom('md'),
                TextColumn::make('donVi.name')->label('Cửa hàng')->visibleFrom('md'),
            ])
            ->recordActions([ViewAction::make()->label('Mở')]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $tien = fn (int|string $state): string => TienIch::tien($state);
        $luc = fn (string $ten, string $nhan): TextEntry => TextEntry::make($ten)->label($nhan)->dateTime('d/m/Y H:i', self::GIO)->visible(fn (DonHang $record): bool => $record->getAttribute($ten) !== null);

        return $schema->columns(1)->components([
            Section::make('Giao đến')->columns(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('ten_nguoi_nhan')->label('Người nhận'),
                TextEntry::make('so_dien_thoai_nhan')->label('Số điện thoại')->url(fn (?string $state): string => 'tel:'.$state)->color('primary'),
                TextEntry::make('dia_chi_giao')->label('Địa chỉ'),
                TextEntry::make('ghi_chu')->label('Ghi chú của khách')->placeholder('—'),
            ]),
            Section::make('Đơn')->columns(['default' => 2, 'md' => 4])->schema([
                TextEntry::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => DonCuaKhach::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
                TextEntry::make('tong_tien')->label('Thu khi giao')->weight('bold')
                    ->formatStateUsing(fn (int $state, DonHang $record): string => $record->daTraTruoc() > 0 ? '0đ (đã trả trước '.TienIch::tien($state).')' : TienIch::tien($state)),
                TextEntry::make('donVi.name')->label('Cửa hàng'),
                $luc('created_at', 'Đặt lúc'),
                TextEntry::make('nguoiGiao.name')->label('Người giao')->visible(fn (DonHang $record): bool => $record->nguoi_giao_id !== null),
                $luc('bat_dau_giao_luc', 'Bắt đầu giao'),
                $luc('hoan_thanh_luc', 'Giao xong'),
                $luc('huy_luc', 'Hủy lúc'),
                TextEntry::make('ly_do_huy')->label('Lý do')->visible(fn (DonHang $record): bool => filled($record->getAttribute('ly_do_huy'))),
            ]),
            Section::make('Hàng')->schema([
                RepeatableEntry::make('chiTiet')->label('Các món')->hiddenLabel()->columns(['default' => 2, 'md' => 6])->schema([
                    TextEntry::make('ten_hang')->label('Món')->columnSpan(['default' => 2, 'md' => 2]),
                    TextEntry::make('so_luong')->label('Số lượng'),
                    TextEntry::make('don_gia')->label('Đơn giá')->formatStateUsing($tien),
                    TextEntry::make('so_seri')->label('Sê-ri / IMEI')->placeholder('—'),
                    TextEntry::make('bao_hanh_den')->label('Bảo hành đến')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('con_lai')
                        ->label('Còn tại cửa hàng')
                        ->state(fn (ChiTietDonHang $record, ViewDonHang $livewire): int => (int) DB::table('ton_kho')
                            ->where(['bien_the_id' => $record->bien_the_id, 'don_vi_id' => $livewire->record->don_vi_id])
                            ->value('so_luong'))
                        ->visible(fn (ViewDonHang $livewire): bool => $livewire->record->trang_thai === 'cho_xac_nhan'),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDonHang::route('/'),
            'view' => ViewDonHang::route('/{record}'),
        ];
    }
}
