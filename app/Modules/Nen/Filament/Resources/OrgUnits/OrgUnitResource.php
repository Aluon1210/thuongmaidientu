<?php

namespace App\Modules\Nen\Filament\Resources\OrgUnits;

use App\Filament\VietHoaChuDau;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\CreateOrgUnit;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\EditOrgUnit;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\ListOrgUnits;
use App\Modules\Nen\Filament\Resources\OrgUnits\Schemas\OrgUnitForm;
use App\Modules\Nen\Filament\Resources\OrgUnits\Tables\OrgUnitsTable;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class OrgUnitResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = OrgUnit::class;

    protected static ?string $slug = 'org-units';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Tổ chức';

    protected static ?string $navigationLabel = 'Cơ cấu tổ chức';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'đơn vị';

    protected static ?string $pluralModelLabel = 'cơ cấu tổ chức';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Chi hien don vi cua nguoi dang dang nhap va moi don vi con.
     *
     * @return Builder<OrgUnit>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return OrgUnit::queryVisibleTo($user);
    }

    public static function form(Schema $schema): Schema
    {
        return OrgUnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrgUnitsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrgUnits::route('/'),
            'create' => CreateOrgUnit::route('/create'),
            'edit' => EditOrgUnit::route('/{record}/edit'),
        ];
    }
}
