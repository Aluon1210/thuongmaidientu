<?php

namespace App\Filament\Resources\NhaCungCap\RelationManagers;

use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Lich su nhap cua mot nha cung cap. Khong loc theo don vi dang chon, de khop so no toan cong ty.
 */
class PhieuNhapRelationManager extends RelationManager
{
    protected static string $relationship = 'phieuNhap';

    protected static ?string $title = 'Phiếu nhập đã hoàn thành';

    protected static ?string $modelLabel = 'phiếu nhập';

    protected static ?string $pluralModelLabel = 'phiếu nhập';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return NhaCungCapResource::xemCongNo();
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('trang_thai', 'hoan_thanh')->with('donVi'))
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có phiếu nhập nào')
            ->columns([
                TextColumn::make('id')->label('Phiếu')->prefix('#'),
                TextColumn::make('hoan_thanh_luc')->label('Nhập kho lúc')->dateTime('d/m/Y H:i', NhaCungCapResource::GIO)->placeholder('—'),
                TextColumn::make('donVi.name')->label('Nơi nhận'),
                TextColumn::make('tong_tien')->label('Tổng tiền')->alignEnd()->formatStateUsing(fn (int $state): string => DonCuaKhach::tien($state)),
            ]);
    }
}
