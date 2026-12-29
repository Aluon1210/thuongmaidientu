<?php

namespace App\Filament\Resources\SanPham;

use App\Filament\Resources\SanPham\Pages\CreateSanPham;
use App\Filament\Resources\SanPham\Pages\EditSanPham;
use App\Filament\Resources\SanPham\Pages\InTem;
use App\Filament\Resources\SanPham\Pages\ListSanPham;
use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Filament\Resources\SanPham\Tables\SanPhamTable;
use App\Filament\VietHoaChuDau;
use App\Models\SanPham;
use App\Modules\SanPham\Filament\Pages\NhapSanPhamTuTep;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SanPhamResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = SanPham::class;

    protected static ?string $slug = 'san-pham';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Hàng hóa';

    protected static ?string $navigationLabel = 'Sản phẩm';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'sản phẩm';

    protected static ?string $pluralModelLabel = 'sản phẩm';

    protected static ?string $recordTitleAttribute = 'ten';

    public static function form(Schema $schema): Schema
    {
        return SanPhamForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SanPhamTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSanPham::route('/'),
            'nhap-tu-tep' => NhapSanPhamTuTep::route('/nhap-tu-tep'),
            'create' => CreateSanPham::route('/create'),
            'edit' => EditSanPham::route('/{record}/edit'),
            'in-tem' => InTem::route('/{record}/in-tem'),
        ];
    }
}
