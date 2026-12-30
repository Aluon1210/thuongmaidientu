<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\BaoCao\Models\QuyTacHoaHong;
use App\Modules\BaoCao\Support\KieuHoaHong;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use UnitEnum;

/**
 * BC-07: chu dat muc hoa hong cho nhom hang hoac rieng cho mot san pham. Bang liet ke nhom hang
 * (san pham duoc dat qua thao tac "Dat rieng cho san pham" o dau trang, vi mot doanh nghiep co
 * nhieu san pham hon nhom hang nhieu).
 */
class DatQuyTacHoaHong extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'dat-quy-tac-hoa-hong';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Quy tắc hoa hồng';

    protected static ?string $title = 'Đặt quy tắc hoa hồng';

    public static function canAccess(): bool
    {
        return Auth::user()?->isOwner() ?? false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => NhomHang::query())
            // Man hinh hep: moi dong thanh mot the, nut cuoi dong khong bi day ra ngoai khung.
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có nhóm hàng nào.')
            ->columns([
                TextColumn::make('ten')->label('Nhóm hàng')
                    ->description(fn (NhomHang $record): ?string => $record->cha?->ten),
                TextColumn::make('hien_hanh')->label('Mức hôm nay')
                    ->state(function (NhomHang $record): string {
                        $ketQua = QuyTacHoaHong::hienHanhKeThuaChoNhom($record);
                        if ($ketQua === null) {
                            return 'Chưa đặt';
                        }

                        $vanBan = self::moTa($ketQua['quy_tac']);

                        return $ketQua['nguon']->id === $record->id ? $vanBan : $vanBan.' (theo '.$ketQua['nguon']->ten.')';
                    }),
                TextColumn::make('sap_toi')->label('Mức sắp tới')
                    ->state(fn (NhomHang $record): string => self::moTa(QuyTacHoaHong::sapToi($record))),
            ])
            ->recordActions([$this->dat()])
            ->headerActions([$this->datChoSanPham()]);
    }

    private function dat(): Action
    {
        return Action::make('dat')->label('Đặt mức')->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading(fn (NhomHang $record): string => 'Đặt mức hoa hồng cho nhóm '.$record->ten)
            ->modalSubmitActionLabel('Lưu')
            ->schema(self::truongMuc())
            ->action(function (NhomHang $record, array $data): void {
                self::luu($record, null, $data);
            });
    }

    private function datChoSanPham(): Action
    {
        return Action::make('dat_san_pham')->label('Đặt riêng cho sản phẩm')->icon(Heroicon::OutlinedTag)
            ->modalSubmitActionLabel('Lưu')
            ->schema([
                Select::make('san_pham_id')->label('Sản phẩm')->searchable()->live()
                    ->getSearchResultsUsing(fn (string $search): array => SanPham::query()->where('ten', 'like', "%{$search}%")->limit(50)->pluck('ten', 'id')->all())
                    ->getOptionLabelUsing(fn (int $value): ?string => SanPham::query()->find($value)?->ten)
                    ->required(),
                TextEntry::make('muc_dang_ap_dung')->label('Mức đang áp dụng')
                    ->state(function (Get $get): string {
                        $sanPham = filled($get('san_pham_id')) ? SanPham::query()->where('id', $get('san_pham_id'))->first() : null;
                        if ($sanPham === null) {
                            return 'Chọn sản phẩm để xem mức đang áp dụng.';
                        }

                        $ketQua = QuyTacHoaHong::nguonMucCho($sanPham, self::homNay());
                        if ($ketQua === null) {
                            return 'Chưa có quy tắc nào áp dụng.';
                        }

                        $vanBan = self::moTa($ketQua['quy_tac']);

                        return $ketQua['quy_tac']->san_pham_id !== null ? $vanBan : $vanBan.' (theo nhóm '.$ketQua['nguon'].')';
                    })
                    ->visible(fn (Get $get): bool => filled($get('san_pham_id'))),
                ...self::truongMuc(),
            ])
            ->action(function (array $data): void {
                $sanPham = SanPham::query()->where('id', $data['san_pham_id'])->firstOrFail();
                self::luu(null, $sanPham, $data);
            });
    }

    /** @return list<Component> */
    private static function truongMuc(): array
    {
        return [
            Radio::make('kieu')->label('Kiểu')
                ->options([KieuHoaHong::PhanTram->value => 'Phần trăm', KieuHoaHong::SoTien->value => 'Số tiền trên mỗi sản phẩm bán ra'])
                ->default(KieuHoaHong::PhanTram->value)->required()->live(),
            TextInput::make('phan_tram')->label('Phần trăm')->numeric()->minValue(0)->maxValue(100)->step(0.01)->suffix('%')
                ->visible(fn (Get $get): bool => $get('kieu') !== KieuHoaHong::SoTien->value)
                ->required(fn (Get $get): bool => $get('kieu') !== KieuHoaHong::SoTien->value),
            TextInput::make('so_tien')->label('Số tiền')->integer()->minValue(0)->maxValue(1_000_000_000)->suffix('₫')
                ->visible(fn (Get $get): bool => $get('kieu') === KieuHoaHong::SoTien->value)
                ->required(fn (Get $get): bool => $get('kieu') === KieuHoaHong::SoTien->value),
            DatePicker::make('ap_dung_tu')->label('Áp dụng từ ngày')->default(self::homNay()->toDateString())
                ->minDate(self::homNay()->toDateString())->required(),
        ];
    }

    /** @param array<string, mixed> $data */
    private static function luu(?NhomHang $nhomHang, ?SanPham $sanPham, array $data): void
    {
        $kieu = KieuHoaHong::from($data['kieu']);
        $muc = $kieu === KieuHoaHong::PhanTram ? (int) round(((float) $data['phan_tram']) * 100) : (int) $data['so_tien'];

        try {
            QuyTacHoaHong::dat(self::nguoi(), $nhomHang, $sanPham, $kieu, $muc, CarbonImmutable::parse($data['ap_dung_tu'], 'Asia/Ho_Chi_Minh'));
        } catch (AuthorizationException|InvalidArgumentException $loi) {
            Notification::make()->danger()->title($loi->getMessage())->send();

            return;
        }

        Notification::make()->success()->title('Đã lưu quy tắc hoa hồng')->send();
    }

    private static function moTa(?QuyTacHoaHong $quyTac): string
    {
        if ($quyTac === null) {
            return 'Chưa đặt';
        }

        return $quyTac->kieu === KieuHoaHong::PhanTram
            ? number_format($quyTac->muc / 100, 2, ',', '.').'%'
            : TienIch::tien($quyTac->muc).'/sp';
    }

    private static function homNay(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Ho_Chi_Minh');
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
