<?php

namespace App\Filament\Resources\NhomHang;

use App\Filament\Resources\NhomHang\Pages\ManageNhomHang;
use App\Filament\VietHoaChuDau;
use App\Models\NhomHang;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class NhomHangResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = NhomHang::class;

    protected static ?string $slug = 'nhom-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Hàng hóa';

    protected static ?string $navigationLabel = 'Nhóm hàng';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'nhóm hàng';

    protected static ?string $pluralModelLabel = 'nhóm hàng';

    protected static ?string $recordTitleAttribute = 'ten';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('ten')
                ->label('Tên nhóm')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                    if (blank($get('duong_dan'))) {
                        $set('duong_dan', Str::slug((string) $state));
                    }
                }),
            TextInput::make('duong_dan')
                ->label('Đường dẫn')
                ->helperText('Chữ không dấu, nối bằng gạch ngang.')
                ->required()
                ->maxLength(255)
                ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                ->unique(ignoreRecord: true)
                ->validationMessages(['regex' => 'Đường dẫn chỉ gồm chữ thường không dấu, số và gạch ngang.', 'unique' => 'Đường dẫn này đã được dùng.']),
            // Chi hai cap: nhom cha phai la nhom cap 1, va nhom dang co nhom con thi khong duoc co cha.
            Select::make('nhom_cha_id')
                ->label('Nhóm cha')
                ->placeholder('Không có (nhóm cấp 1)')
                ->options(fn (?NhomHang $record): array => NhomHang::query()
                    ->whereNull('nhom_cha_id')
                    ->whereKeyNot($record->id ?? 0)
                    ->orderBy('ten')
                    ->pluck('ten', 'id')
                    ->all())
                ->disabled(fn (?NhomHang $record): bool => $record?->con()->exists() === true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('cha')->withCount('sanPham'))
            ->defaultSort('ten')
            // Man hinh hep: moi dong thanh mot the, nut cuoi dong khong bi day ra ngoai khung.
            ->stackedOnMobile()
            ->emptyStateHeading('Không có nhóm hàng nào')
            ->columns([
                TextColumn::make('ten')->label('Tên nhóm')->searchable()->sortable(),
                TextColumn::make('cha.ten')->label('Nhóm cha')->placeholder('—'),
                TextColumn::make('san_pham_count')->label('Sản phẩm'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->failureNotificationTitle('Không xóa được: nhóm còn sản phẩm hoặc nhóm con.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNhomHang::route('/')];
    }
}
