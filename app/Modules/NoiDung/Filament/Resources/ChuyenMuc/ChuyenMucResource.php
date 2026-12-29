<?php

namespace App\Modules\NoiDung\Filament\Resources\ChuyenMuc;

use App\Filament\VietHoaChuDau;
use App\Modules\NoiDung\Filament\Resources\ChuyenMuc\Pages\ManageChuyenMuc;
use App\Modules\NoiDung\Models\ChuyenMuc;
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

/** Chuyen muc tin tuc (ND-02). Quyen o ChuyenMucPolicy. */
class ChuyenMucResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = ChuyenMuc::class;

    protected static ?string $slug = 'chuyen-muc';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    protected static ?string $navigationLabel = 'Chuyên mục';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'chuyên mục';

    protected static ?string $pluralModelLabel = 'chuyên mục';

    protected static ?string $recordTitleAttribute = 'ten';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('ten')
                ->label('Tên chuyên mục')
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
            Select::make('chuyen_muc_cha_id')
                ->label('Chuyên mục cha')
                ->placeholder('Không có (cấp 1)')
                ->searchable()
                ->options(fn (?ChuyenMuc $record): array => ChuyenMuc::luaChon($record?->id)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('cha')->withCount(['baiViet' => fn ($baiViet) => $baiViet->withTrashed()]))
            ->defaultSort('ten')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có chuyên mục nào')
            ->columns([
                TextColumn::make('ten')->label('Tên chuyên mục')->searchable()->sortable()->wrap(),
                TextColumn::make('cha.ten')->label('Chuyên mục cha')->placeholder('—'),
                TextColumn::make('bai_viet_count')->label('Bài viết'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->failureNotificationTitle(fn (ChuyenMuc $record): string => 'Không xóa được. '.$record->lyDoKhongXoa()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageChuyenMuc::route('/')];
    }
}
