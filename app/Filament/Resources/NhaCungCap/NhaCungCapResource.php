<?php

namespace App\Filament\Resources\NhaCungCap;

use App\Filament\Resources\NhaCungCap\Pages\ManageNhaCungCap;
use App\Models\NhaCungCap;
use BackedEnum;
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
use UnitEnum;

class NhaCungCapResource extends Resource
{
    protected static ?string $model = NhaCungCap::class;

    protected static ?string $slug = 'nha-cung-cap';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?string $navigationLabel = 'Nhà cung cấp';

    protected static ?string $modelLabel = 'nhà cung cấp';

    protected static ?string $pluralModelLabel = 'nhà cung cấp';

    protected static ?string $recordTitleAttribute = 'ten';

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
            ->emptyStateHeading('Chưa có nhà cung cấp nào')
            ->columns([
                // Giu be rong toi thieu de ten khong bi bop thanh moi dong mot tu tren dien thoai.
                TextColumn::make('ten')->label('Tên')->searchable()->sortable()->wrap()->extraCellAttributes(['style' => 'min-width: 11rem']),
                TextColumn::make('so_dien_thoai')->label('Số điện thoại')->searchable()->placeholder('—'),
                TextColumn::make('dia_chi')->label('Địa chỉ')->placeholder('—')->wrap()->visibleFrom('md'),
                TextColumn::make('ma_so_thue')->label('Mã số thuế')->placeholder('—')->visibleFrom('lg'),
                IconColumn::make('dang_hoat_dong')->label('Hoạt động')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('dang_hoat_dong')->label('Đang hoạt động'),
            ])
            ->recordActions([
                // Nguoi chi duoc xem can doc ghi chu; ai sua duoc thi da co nut sua.
                ViewAction::make()->hidden(fn (NhaCungCap $record): bool => static::canEdit($record)),
                EditAction::make(),
                DeleteAction::make()->failureNotificationTitle('Không xóa được: nhà cung cấp đã có phiếu nhập hoặc phiếu chi. Hãy tắt "Đang hoạt động".'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNhaCungCap::route('/')];
    }
}
