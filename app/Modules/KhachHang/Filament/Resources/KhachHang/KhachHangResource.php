<?php

namespace App\Modules\KhachHang\Filament\Resources\KhachHang;

use App\Filament\VietHoaChuDau;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\EditKhachHang;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\ListKhachHang;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\ViewKhachHang;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\KhachHang\Support\LichSuMua;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Man hinh khach hang (the KH-01). Du lieu ca nhan: khong tim kiem chung, tu khoa khong len dia chi trang.
 */
class KhachHangResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = KhachHang::class;

    protected static ?string $slug = 'khach-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Khách hàng';

    protected static ?string $modelLabel = 'khách hàng';

    protected static ?string $pluralModelLabel = 'Khách hàng';

    protected static ?string $recordTitleAttribute = 'ten';

    protected static bool $isGloballySearchable = false;

    /**
     * Ranh gioi pham vi: danh sach, xem va sua deu di qua day, mo thang ngoai pham vi ra 404.
     *
     * @return Builder<KhachHang>
     */
    public static function getEloquentQuery(): Builder
    {
        return KhachHang::query()->trongPhamVi(self::nguoi());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            // "0912 345 678" la mot so, khong phai ba tu.
            ->splitSearchTerms(false)
            ->searchPlaceholder('Số điện thoại')
            ->emptyStateHeading(fn (ListKhachHang $livewire): string => match (true) {
                blank($livewire->getTableSearch()) => 'Chưa có khách hàng nào',
                self::nguoi()->isOwner() => 'Không tìm thấy khách nào',
                default => KhachHang::KHONG_THAY,
            })
            ->columns([
                TextColumn::make('ten')->label('Tên')->wrap()->extraAttributes(['translate' => 'no']),
                TextColumn::make('so_dien_thoai')->label('Số điện thoại')->formatStateUsing(fn (string $state): ?string => SoDienThoai::hien($state))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->scopes(['timSo' => [$search]])),
                TextColumn::make('dia_chi')->label('Địa chỉ')->placeholder('—')->wrap()->visibleFrom('md'),
            ])
            ->recordActions([ViewAction::make()->label('Mở'), EditAction::make()]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('ten')->label('Tên khách')->required()->maxLength(255),
            TextInput::make('so_dien_thoai')->label('Số điện thoại')->tel()->required()->maxLength(20)
                ->formatStateUsing(fn (?string $state): ?string => SoDienThoai::hien($state))
                ->disabled(fn (?KhachHang $record): bool => $record?->tai_khoan_id !== null)
                ->helperText(fn (?KhachHang $record): ?string => $record?->tai_khoan_id !== null
                    ? 'Khách đã có tài khoản trên trang web. Khách tự xác minh số mới trong tài khoản của mình.'
                    : null),
            TextInput::make('email')->label('Email')->email()->maxLength(255),
            DatePicker::make('ngay_sinh')->label('Ngày sinh')->native(false)->displayFormat('d/m/Y')->maxDate(now())
                ->helperText('Dùng để gửi thư chúc mừng sinh nhật.'),
            TextInput::make('dia_chi')->label('Địa chỉ')->maxLength(255),
            Textarea::make('ghi_chu')->label('Ghi chú')->rows(3)->maxLength(1000),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Thông tin')->columns(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('so_dien_thoai')->label('Số điện thoại')->formatStateUsing(fn (string $state): ?string => SoDienThoai::hien($state))->url(fn (string $state): string => 'tel:'.$state)->color('primary'),
                TextEntry::make('email')->label('Email')->placeholder('—'),
                TextEntry::make('diem')->label('Điểm')->state(fn (KhachHang $record): int => $record->diem())->numeric(thousandsSeparator: '.')->weight('bold')
                    ->color(fn (int $state): ?string => $state < 0 ? 'danger' : null)
                    ->helperText(fn (KhachHang $record): ?string => $record->diem() < 0 ? 'Âm vì khách đã tiêu điểm của đơn bị hủy hoặc hàng trả lại. Điểm tích sau sẽ bù vào.' : null),
                TextEntry::make('hang')->label('Hạng thành viên')->state(fn (KhachHang $record): string => $record->dongHang())
                    ->helperText(fn (KhachHang $record): string => 'Mua '.TienIch::tien($record->hang()['chiTieu']).' trong 12 tháng gần nhất.'),
                TextEntry::make('ngay_sinh')->label('Ngày sinh')->date('d/m/Y')->placeholder('—'),
                TextEntry::make('ngung_nhan_thu_at')->label('Thư tri ân')->state(fn (KhachHang $record): string => $record->ngung_nhan_thu_at === null ? 'Đang nhận' : 'Đã ngừng nhận'),
                TextEntry::make('dia_chi')->label('Địa chỉ')->placeholder('—'),
                TextEntry::make('ghi_chu')->label('Ghi chú')->placeholder('—'),
                TextEntry::make('tai_khoan')->label('Tài khoản trang web')->state(fn (KhachHang $record): string => $record->tai_khoan_id === null ? 'Chưa có' : 'Đã có'),
            ]),
            View::make('filament.partials.lich-su-mua')
                ->viewData(fn (KhachHang $record): array => ['lichSu' => LichSuMua::cua(self::nguoi(), $record)]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKhachHang::route('/'),
            'view' => ViewKhachHang::route('/{record}'),
            'edit' => EditKhachHang::route('/{record}/sua'),
        ];
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
