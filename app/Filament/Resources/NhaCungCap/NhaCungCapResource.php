<?php

namespace App\Filament\Resources\NhaCungCap;

use App\Filament\Resources\NhaCungCap\Pages\CongNoNhaCungCap;
use App\Filament\Resources\NhaCungCap\Pages\ManageNhaCungCap;
use App\Filament\Resources\NhaCungCap\RelationManagers\PhieuChiRelationManager;
use App\Filament\Resources\NhaCungCap\RelationManagers\PhieuNhapRelationManager;
use App\Filament\VietHoaChuDau;
use App\Models\NhaCungCap;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class NhaCungCapResource extends Resource
{
    use VietHoaChuDau;

    public const GIO = 'Asia/Ho_Chi_Minh';

    protected static ?string $model = NhaCungCap::class;

    protected static ?string $slug = 'nha-cung-cap';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?string $navigationLabel = 'Nhà cung cấp';

    protected static ?string $modelLabel = 'nhà cung cấp';

    protected static ?string $pluralModelLabel = 'nhà cung cấp';

    protected static ?string $recordTitleAttribute = 'ten';

    /** Cong no la so lieu toan cong ty: mot cong cho cot, nut, trang va hai bang lich su. */
    public static function xemCongNo(): bool
    {
        return Gate::allows('viewAny', PhieuChiNhaCungCap::class);
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('ten')->label('Tên nhà cung cấp')->required()->maxLength(255),
            TextInput::make('so_dien_thoai')->label('Số điện thoại')->tel()->maxLength(30),
            TextInput::make('dia_chi')->label('Địa chỉ')->maxLength(255),
            TextInput::make('ma_so_thue')->label('Mã số thuế')->maxLength(20),
            Textarea::make('ghi_chu')->label('Ghi chú')->rows(3)->maxLength(1000),
            Toggle::make('dang_hoat_dong')
                ->label('Đang hoạt động')
                ->helperText('Ngừng hợp tác thì tắt, không xóa, để giữ lịch sử.')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ten')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có nhà cung cấp nào')
            ->modifyQueryUsing(fn (Builder $query): Builder => self::xemCongNo() ? $query->scopes(['kemCongNo' => [PhamViTien::nuoc(self::nguoi())]]) : $query)
            ->columns([
                // Giu be rong toi thieu de ten khong bi bop thanh moi dong mot tu tren dien thoai.
                TextColumn::make('ten')->label('Tên')->extraAttributes(['translate' => 'no'])->searchable()->sortable()->wrap()->extraCellAttributes(['style' => 'min-width: 11rem']),
                TextColumn::make('so_dien_thoai')->label('Số điện thoại')->searchable()->placeholder('—'),
                TextColumn::make('dia_chi')->label('Địa chỉ')->placeholder('—')->wrap()->visibleFrom('md'),
                TextColumn::make('ma_so_thue')->label('Mã số thuế')->placeholder('—')->visibleFrom('lg'),
                TextColumn::make('con_no')
                    ->label('Còn nợ')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state): string => TienIch::tien($state, PhamViTien::tienTe(self::nguoi())))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $direction === 'desc' ? $query->orderByDesc('con_no') : $query->orderBy('con_no'))
                    ->visible(fn (): bool => self::xemCongNo()),
                IconColumn::make('dang_hoat_dong')->label('Hoạt động')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('dang_hoat_dong')->label('Đang hoạt động'),
            ])
            ->recordActions([
                Action::make('congNo')
                    ->label('Công nợ')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->url(fn (NhaCungCap $record): string => static::getUrl('cong-no', ['record' => $record]))
                    ->visible(fn (): bool => self::xemCongNo()),
                // Nguoi chi duoc xem can doc ghi chu; ai sua duoc thi da co nut sua.
                ViewAction::make()->hidden(fn (NhaCungCap $record): bool => static::canEdit($record)),
                EditAction::make(),
                DeleteAction::make()->failureNotificationTitle('Không xóa được: nhà cung cấp đã có phiếu nhập hoặc phiếu chi. Hãy tắt "Đang hoạt động".'),
            ]);
    }

    public static function getRelations(): array
    {
        return [PhieuNhapRelationManager::class, PhieuChiRelationManager::class];
    }

    public static function getPages(): array
    {
        // Khoa 'cong-no' chu khong phai 'view': nut Xem cua nguoi khong co quyen cong no van mo hop thoai.
        return [
            'index' => ManageNhaCungCap::route('/'),
            'cong-no' => CongNoNhaCungCap::route('/{record}/cong-no'),
        ];
    }
}
