<?php

namespace App\Filament\Resources\AlbumAnh;

use App\Filament\Resources\AlbumAnh\Pages\ManageAlbumAnh;
use App\Filament\VietHoaChuDau;
use App\Models\AlbumAnh;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AlbumAnhResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = AlbumAnh::class;

    protected static ?string $slug = 'album-anh';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Hàng hóa';

    protected static ?string $navigationLabel = 'Album ảnh';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'album';

    protected static ?string $pluralModelLabel = 'album ảnh';

    protected static ?string $recordTitleAttribute = 'ten';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('ten')->label('Tên album')->required()->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('anh'))
            ->defaultSort('ten')
            ->emptyStateHeading('Không có album nào')
            ->columns([
                TextColumn::make('ten')->label('Tên album')->searchable(),
                TextColumn::make('anh_count')->label('Số ảnh'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Ảnh trong album vẫn được giữ trong kho.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAlbumAnh::route('/')];
    }
}
