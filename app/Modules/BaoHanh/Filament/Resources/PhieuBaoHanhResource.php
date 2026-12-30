<?php

namespace App\Modules\BaoHanh\Filament\Resources;

use App\Filament\VietHoaChuDau;
use App\Modules\BaoHanh\Actions\XuLyBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\Pages\CreatePhieuBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\Pages\ListPhieuBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\Pages\ViewPhieuBaoHanh;
use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class PhieuBaoHanhResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = PhieuBaoHanh::class;

    protected static ?string $slug = 'bao-hanh';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Tiếp nhận bảo hành';

    protected static ?string $modelLabel = 'phiếu bảo hành';

    protected static ?string $pluralModelLabel = 'phiếu bảo hành';

    public static function nguoi(): User
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        return $nguoi;
    }

    /** @return Builder<PhieuBaoHanh> */
    public static function getEloquentQuery(): Builder
    {
        return PhieuBaoHanh::query()->thayDuoc(self::nguoi())->with(['donVi', 'nguoiPhuTrach']);
    }

    /** @return array<int, string> */
    public static function cuaHang(): array
    {
        return OrgUnit::queryVisibleTo(self::nguoi())->where('type', OrgUnitType::Store)->where('is_active', true)->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    public static function kyThuatVien(?int $donVi = null): array
    {
        return User::query()->where('is_active', true)->whereHas('assignments', fn (Builder $q) => $q
            ->whereIn('org_unit_id', array_keys(self::cuaHang()))->when($donVi, fn (Builder $q) => $q->where('org_unit_id', $donVi))
            ->whereHas('role', fn (Builder $q) => $q->where('name', 'Kỹ thuật viên')))->pluck('name', 'id')->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Tra cứu máy')->description('Nhập chính xác mã hóa đơn, số điện thoại hoặc sê-ri. Chỉ hiện máy còn hạn và chưa gửi bảo hành.')->schema([
                TextInput::make('tu_khoa')->label('Tra cứu chứng từ')->required()->maxLength(100)->live(onBlur: true)
                    ->default(fn (): ?string => preg_match('/^DH[0-9]{6,18}$/', $ma = (string) request()->query('hoa_don', '')) ? $ma : null)
                    ->afterStateUpdated(fn (Set $set) => $set('chi_tiet_don_hang_id', null)),
                Select::make('chi_tiet_don_hang_id')->label('Máy cần bảo hành')->required()
                    ->options(fn (Get $get): array => app(XuLyBaoHanh::class)->timMay(self::nguoi(), (string) $get('tu_khoa')))
                    ->helperText('Không thấy máy? Kiểm tra lại chứng từ, hạn bảo hành, hoặc máy đang có phiếu chưa trả.')->searchable(),
                Select::make('don_vi_id')->label('Cửa hàng tiếp nhận')->options(fn (): array => self::cuaHang())
                    ->default(fn (): ?int => count(self::cuaHang()) === 1 ? array_key_first(self::cuaHang()) : null)->required(),
            ]),
            Section::make('Thông tin tiếp nhận')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('ten_nguoi_giao')->label('Người giao máy')->required()->maxLength(255),
                TextInput::make('so_dien_thoai_lien_he')->label('Điện thoại liên hệ')->tel()->required()->maxLength(20),
                TextInput::make('so_seri')->label('Sê-ri trên máy')->maxLength(255)->helperText('Để trống để dùng sê-ri trên chứng từ.'),
                DatePicker::make('ngay_hen_tra')->label('Ngày hẹn trả')->minDate(now('Asia/Ho_Chi_Minh')->toDateString()),
                Textarea::make('mo_ta_loi')->label('Lỗi khách phản ánh')->required()->maxLength(5000),
                Textarea::make('tinh_trang_tiep_nhan')->label('Tình trạng máy khi nhận')->required()->maxLength(5000),
                Textarea::make('phu_kien_kem_theo')->label('Phụ kiện kèm theo')->maxLength(5000),
                Textarea::make('ghi_chu_noi_bo')->label('Ghi chú nội bộ')->maxLength(5000),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->stackedOnMobile()
            ->emptyStateHeading('Chưa có phiếu bảo hành phù hợp')
            ->emptyStateDescription('Thử đổi bộ lọc hoặc tiếp nhận máy từ hóa đơn đã bán.')
            ->columns([
                TextColumn::make('id')->label('Mã phiếu')->formatStateUsing(fn (PhieuBaoHanh $record): string => $record->ma())
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('id', preg_replace('/^BH/i', '', trim($search)))),
                TextColumn::make('ten_hang')->label('Máy')->wrap()->searchable(),
                TextColumn::make('so_seri')->label('Sê-ri')->searchable()->placeholder('—'),
                TextColumn::make('so_dien_thoai_lien_he')->label('Điện thoại')->formatStateUsing(fn (string $state): ?string => SoDienThoai::hien($state))
                    ->searchable(query: fn (Builder $query, string $search): Builder => SoDienThoai::loc($query, 'so_dien_thoai_lien_he', $search)),
                TextColumn::make('donVi.name')->label('Cửa hàng')->wrap(),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()->formatStateUsing(fn (string $state): string => PhieuBaoHanh::TRANG_THAI[$state])
                    ->color(fn (string $state): string => match ($state) {
                        'da_tra' => 'success', 'cho_tra' => 'warning', 'dang_xu_ly' => 'info', default => 'gray'
                    }),
                TextColumn::make('nguoiPhuTrach.name')->label('Kỹ thuật viên')->placeholder('Chưa phân công'),
                TextColumn::make('ngay_hen_tra')->label('Hẹn trả')->date('d/m/Y')->placeholder('—'),
            ])->filters([
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(PhieuBaoHanh::TRANG_THAI),
                SelectFilter::make('don_vi_id')->label('Cửa hàng')->options(fn (): array => self::cuaHang()),
                SelectFilter::make('nguoi_phu_trach_id')->label('Kỹ thuật viên')->options(fn (): array => self::kyThuatVien()),
                Filter::make('hen_tra')->label('Hẹn trả')->schema([DatePicker::make('tu')->label('Từ ngày'), DatePicker::make('den')->label('Đến ngày')])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['tu'] ?? null, fn (Builder $q, string $ngay): Builder => $q->whereDate('ngay_hen_tra', '>=', $ngay))
                        ->when($data['den'] ?? null, fn (Builder $q, string $ngay): Builder => $q->whereDate('ngay_hen_tra', '<=', $ngay))),
            ])->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $cot = ['ten_hang' => 'Máy', 'so_seri' => 'Sê-ri', 'donVi.name' => 'Cửa hàng nhận', 'nguoiPhuTrach.name' => 'Kỹ thuật viên',
            'ten_nguoi_giao' => 'Người giao máy', 'so_dien_thoai_lien_he' => 'Liên hệ', 'mo_ta_loi' => 'Lỗi khách phản ánh',
            'tinh_trang_tiep_nhan' => 'Tình trạng khi nhận', 'phu_kien_kem_theo' => 'Phụ kiện', 'ket_qua_xu_ly' => 'Kết quả xử lý',
            'ghi_chu_noi_bo' => 'Ghi chú nội bộ', 'ten_nguoi_nhan_lai' => 'Người nhận lại'];
        $entries = [TextEntry::make('trang_thai')->label('Trạng thái')->badge()->formatStateUsing(fn (string $state): string => PhieuBaoHanh::TRANG_THAI[$state])];
        foreach ($cot as $ten => $nhan) {
            $entry = TextEntry::make($ten)->label($nhan)->placeholder('—');
            $entries[] = $ten === 'so_dien_thoai_lien_he' ? $entry->formatStateUsing(fn (string $state): ?string => SoDienThoai::hien($state)) : $entry;
        }
        foreach (['bao_hanh_den' => 'Bảo hành đến', 'ngay_hen_tra' => 'Hẹn trả'] as $ten => $nhan) {
            $entries[] = TextEntry::make($ten)->label($nhan)->date('d/m/Y')->placeholder('—');
        }
        foreach (['tiep_nhan_luc' => 'Tiếp nhận', 'bat_dau_xu_ly_luc' => 'Bắt đầu xử lý', 'san_sang_tra_luc' => 'Sẵn sàng trả', 'tra_luc' => 'Đã bàn giao'] as $ten => $nhan) {
            $entries[] = TextEntry::make($ten)->label($nhan)->dateTime('d/m/Y H:i', 'Asia/Ho_Chi_Minh')->placeholder('Chưa thực hiện');
        }

        return $schema->columns(1)->components([
            Section::make('Phiếu bảo hành')->columns(['default' => 1, 'md' => 2])->schema($entries),
            Section::make('Lịch sử thao tác')->schema([
                TextEntry::make('lich_su')->hiddenLabel()->listWithLineBreaks()->state(fn (PhieuBaoHanh $record): array => Activity::query()
                    ->where('log_name', 'bao_hanh')->where('subject_type', $record->getMorphClass())->where('subject_id', $record->id)
                    ->with('causer')->orderBy('id')->get()->map(fn (Activity $a): string => $a->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i').' · '.$a->description.' · '.($a->causer?->getAttribute('name') ?? 'Hệ thống'))->all()),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPhieuBaoHanh::route('/'), 'create' => CreatePhieuBaoHanh::route('/create'), 'view' => ViewPhieuBaoHanh::route('/{record}')];
    }
}
