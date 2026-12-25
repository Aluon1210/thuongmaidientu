<?php

namespace App\Modules\Nen\Filament\Resources\OrgUnits\Tables;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Kalnoy\Nestedset\QueryBuilder;

class OrgUnitsTable
{
    public static function configure(Table $table): Table
    {
        $baseDepth = self::baseDepth();

        return $table
            // Sap theo _lft de hien dung thu tu cay; withDepth de thut le ten theo cap.
            ->modifyQueryUsing(fn (QueryBuilder $query): QueryBuilder => $query->withDepth()->withCount('assignments')->with('province'))
            ->defaultSort('_lft')
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('name')
                    ->label('Tên')
                    ->formatStateUsing(fn (string $state, OrgUnit $record): string => str_repeat('— ', max(0, (int) $record->getAttribute('depth') - $baseDepth)).$state)
                    ->weight(fn (OrgUnit $record): ?string => $record->type === OrgUnitType::Store ? null : 'bold')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge(),
                TextColumn::make('code')
                    ->label('Mã')
                    ->searchable(),
                TextColumn::make('province.name')
                    ->label('Tỉnh')
                    ->placeholder('—'),
                TextColumn::make('assignments_count')
                    ->label('Nhân viên'),
                TextColumn::make('phone')
                    ->label('Điện thoại')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('address')
                    ->label('Địa chỉ')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Hoạt động')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Loại')
                    ->options(OrgUnitType::class),
                TernaryFilter::make('is_active')
                    ->label('Đang hoạt động'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * Do sau cua don vi nguoi dung, de cap tren cung cua ho khong bi thut le.
     */
    private static function baseDepth(): int
    {
        $user = Auth::user();
        $unit = $user instanceof User && ! $user->isOwner() ? $user->activeUnit() : null;

        // Quan ly tinh thay cua hang cua nhieu chuoi, khong thut le.
        if ($unit?->type === OrgUnitType::Province) {
            return PHP_INT_MAX;
        }

        return $unit?->depth() ?? 0;
    }
}
