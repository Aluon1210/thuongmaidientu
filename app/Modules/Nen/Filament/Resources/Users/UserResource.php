<?php

namespace App\Modules\Nen\Filament\Resources\Users;

use App\Filament\VietHoaChuDau;
use App\Modules\Nen\Filament\Resources\Users\Pages\CreateUser;
use App\Modules\Nen\Filament\Resources\Users\Pages\EditUser;
use App\Modules\Nen\Filament\Resources\Users\Pages\ListUsers;
use App\Modules\Nen\Filament\Resources\Users\Schemas\UserForm;
use App\Modules\Nen\Filament\Resources\Users\Tables\UsersTable;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Tai khoan nhan vien. Khach tu dang ky tren website (khong co phan cong) khong hien o day.
 */
class UserResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Tổ chức';

    protected static ?string $navigationLabel = 'Nhân viên';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'nhân viên';

    protected static ?string $pluralModelLabel = 'nhân viên';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return User::query()
            ->staffVisibleTo($user)
            ->with(['assignments.orgUnit', 'assignments.role.permissions']);
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
