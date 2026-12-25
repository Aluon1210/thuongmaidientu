<?php

namespace App\Modules\Nen\Filament\Resources\Users\Tables;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\StaffAssignment;
use App\Modules\Nen\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('ma_nhan_vien')
                    ->label('Mã NV')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Họ tên')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('assignment_labels')
                    ->label('Phân công')
                    ->badge()
                    ->state(fn (User $record): array => $record->assignments
                        ->sortBy(fn (StaffAssignment $assignment): int => $assignment->orgUnit->_lft)
                        ->map(fn (StaffAssignment $assignment): string => $assignment->orgUnit->name.' · '.$assignment->role->label())
                        ->values()
                        ->all()),
                IconColumn::make('is_active')
                    ->label('Đang làm')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('org_unit')
                    ->label('Nơi làm')
                    ->options(function (): array {
                        /** @var User $user */
                        $user = Auth::user();

                        return OrgUnit::treeOptions($user);
                    })
                    ->searchable()
                    // Chon mot don vi thi hien ca nhan vien cua cac don vi con.
                    ->query(function (Builder $query, array $data): Builder {
                        $unit = filled($data['value'] ?? null) ? OrgUnit::query()->whereKey($data['value'])->first() : null;

                        return $unit === null ? $query : $query->whereHas(
                            'assignments',
                            fn (Builder $assignments): Builder => $assignments->whereIn(
                                'org_unit_id',
                                OrgUnit::queryWithin($unit)->select('id'),
                            ),
                        );
                    }),
                SelectFilter::make('role')
                    ->label('Vai trò')
                    ->options(fn (): array => Role::query()->orderBy('name')->get()
                        ->mapWithKeys(fn (Role $role): array => [$role->id => $role->label()])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->whereHas('assignments', fn (Builder $assignments): Builder => $assignments->where('role_id', $data['value']))),
                TernaryFilter::make('is_active')
                    ->label('Đang làm việc'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
