<?php

namespace App\Modules\DonTrucTuyen\Filament\Resources\DonHang;

use App\Filament\VietHoaChuDau;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ListDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ViewDonHang;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Don dat tren trang web (thiet ke: man-hinh-don-truc-tuyen). Chi xem va xu ly, khong tao sua xoa.
 */
class DonHangResource extends Resource
{
    use VietHoaChuDau;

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

                        return $query->where(fn (Builder $q) => SoDienThoai::loc($q, 'so_dien_thoai_nhan', $search)
                            ->when($so > 0, fn (Builder $q) => $q->orWhere('id', $so)));
                    }),
                TextColumn::make('created_at')->label('Đặt lúc')->dateTime('d/m/Y H:i', self::GIO)->wrap()->visibleFrom('md'),
                TextColumn::make('ten_nguoi_nhan')->label('Người nhận')->description(fn (DonHang $record): ?string => SoDienThoai::hien($record->getAttribute('so_dien_thoai_nhan')))->wrap(),
                TextColumn::make('tong_tien')->label('Tổng tiền')->alignEnd()->formatStateUsing(fn (int $state, DonHang $record): string => TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id))),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => DonCuaKhach::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => self::MAU[$state] ?? 'gray'),
                TextColumn::make('nguoiGiao.name')->label('Người giao')->placeholder('—')->wrap()->visibleFrom('md')
                    // Don cho xac nhan chua co nguoi giao: bo cot de nut cuoi dong khong bi day khuat o 1280px.
                    ->visible(fn (ListDonHang $livewire): bool => $livewire->activeTab !== 'cho'),
                TextColumn::make('donVi.name')->label('Cửa hàng')->wrap()->visibleFrom('md'),
            ])
            ->recordActions([
                ViewAction::make()->label('Mở'),
                self::hopTuChoi(Action::make('tuChoi'), [Hidden::make('don_vi')])
                    // XuLyDonHang tu mo giao dich.
                    ->databaseTransaction(false)
                    ->authorize(fn (DonHang $record): bool => Gate::allows('xuLy', $record))
                    ->visible(fn (DonHang $record): bool => $record->trang_thai === 'cho_xac_nhan')
                    // Cua hang giu don luc nguoi bam nhin thay dong nay, chot khi mo hop.
                    ->mountUsing(fn (Schema $schema, DonHang $record, ListDonHang $livewire) => $schema->fill(['don_vi' => $livewire->donViDaThay[$record->id] ?? $record->don_vi_id]))
                    ->action(function (DonHang $record, array $data, ListDonHang $livewire): void {
                        /** @var User $nguoi */
                        $nguoi = Auth::user();

                        try {
                            app(XuLyDonHang::class)->tuChoiNhan((clone $record)->forceFill(['don_vi_id' => (int) $data['don_vi']]), $nguoi, $data['ly_do']);
                        } catch (ValidationException $loi) {
                            Notification::make()->danger()->title($loi->getMessage())->persistent()->send();

                            return;
                        }

                        Notification::make()->success()->title(self::daTuChoi($record->refresh()))->send();
                        $livewire->dispatch('refresh-sidebar');
                    }),
            ]);
    }

    /**
     * Hop tu choi nhan don, dung chung cho danh sach va trang chi tiet (the WEB-12).
     *
     * @param  list<Hidden>  $them
     */
    public static function hopTuChoi(Action $action, array $them = []): Action
    {
        return $action
            ->label('Từ chối')
            ->color('danger')
            ->icon(Heroicon::OutlinedXCircle)
            ->modalHeading('Từ chối đơn')
            ->modalSubmitActionLabel('Từ chối đơn')
            ->modalDescription(function (DonHang $record): string {
                /** @var User $nguoi */
                $nguoi = Auth::user();
                $noi = app(XuLyDonHang::class)->cuaHangNhanDuoc($record, $nguoi)[0] ?? null;

                return $noi === null
                    ? 'Không còn cửa hàng nào nhận được: đơn sẽ bị hủy và khách được báo.'
                    : 'Đơn sẽ chuyển sang '.$noi['ten'].'. Cửa hàng đó và khách được báo.';
            })
            ->schema([...$them, Textarea::make('ly_do')->label('Lý do')->required()->maxLength(255)]);
    }

    /** Loi bao sau khi tu choi, doc tu don da tai lai. */
    public static function daTuChoi(DonHang $don): string
    {
        return $don->trang_thai === 'da_huy'
            ? 'Đã từ chối. Không còn cửa hàng nào nhận được nên đơn đã hủy.'
            : 'Đã từ chối. Đơn chuyển sang '.$don->donVi->name.'.';
    }

    public static function infolist(Schema $schema): Schema
    {
        $tien = fn (int|string $state, ChiTietDonHang $record, ViewDonHang $livewire): string => TienIch::tien($state, OrgUnit::tienTeCua($livewire->record->don_vi_id));
        $luc = fn (string $ten, string $nhan): TextEntry => TextEntry::make($ten)->label($nhan)->dateTime('d/m/Y H:i', self::GIO)->visible(fn (DonHang $record): bool => $record->getAttribute($ten) !== null);

        return $schema->columns(1)->components([
            Section::make('Giao đến')->columns(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('ten_nguoi_nhan')->label('Người nhận'),
                TextEntry::make('so_dien_thoai_nhan')->label('Số điện thoại')->formatStateUsing(fn (string $state): ?string => SoDienThoai::hien($state))->url(fn (?string $state): string => 'tel:'.$state)->color('primary'),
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
                    ->formatStateUsing(fn (int $state, DonHang $record): string => $record->daTraTruoc() > 0 ? TienIch::tien(0, OrgUnit::tienTeCua($record->don_vi_id)).' (đã trả trước '.TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id)).')' : TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id))),
                TextEntry::make('donVi.name')->label('Cửa hàng'),
                $luc('created_at', 'Đặt lúc'),
                TextEntry::make('nguoiGiao.name')->label('Người giao')->visible(fn (DonHang $record): bool => $record->nguoi_giao_id !== null),
                $luc('bat_dau_giao_luc', 'Bắt đầu giao'),
                $luc('hoan_thanh_luc', 'Giao xong'),
                $luc('huy_luc', 'Hủy lúc'),
                TextEntry::make('ly_do_huy')->label('Lý do')->visible(fn (DonHang $record): bool => filled($record->getAttribute('ly_do_huy'))),
            ]),
            Section::make('Cửa hàng đã từ chối')
                ->visible(fn (DonHang $record): bool => XuLyDonHang::lanTuChoi($record)->isNotEmpty())
                ->schema([
                    TextEntry::make('tu_choi')
                        ->hiddenLabel()
                        ->listWithLineBreaks()
                        ->state(fn (DonHang $record): array => XuLyDonHang::lanTuChoi($record)
                            ->map(fn (Activity $a): string => ($a->properties['old']['cua_hang'] ?? '—').' · '
                                .$a->created_at?->timezone(self::GIO)->format('d/m/Y H:i').' · '.($a->properties['attributes']['ly_do'] ?? ''))
                            ->all()),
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
                        ->state(function (ChiTietDonHang $record, ViewDonHang $livewire): string {
                            $don = $livewire->record;
                            $ton = (int) DB::table('ton_kho')->where(['bien_the_id' => $record->bien_the_id, 'don_vi_id' => $don->don_vi_id])->value('so_luong');
                            $khac = $livewire->giuChoDonKhac()[$record->bien_the_id] ?? 0;

                            return $khac > 0 ? "{$ton} ({$khac} đang giữ cho đơn khác)" : (string) $ton;
                        })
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
