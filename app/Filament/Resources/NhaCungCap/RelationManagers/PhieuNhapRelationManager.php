<?php

namespace App\Filament\Resources\NhaCungCap\RelationManagers;

use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Lich su nhap cua mot nha cung cap. Khong loc theo don vi dang chon, chi theo nuoc dang xem, de khop so no.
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
            ->modifyQueryUsing(fn (Builder $query): Builder => PhamViTien::loc($query->where('trang_thai', 'hoan_thanh')->with('donVi'), Auth::user()))
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có phiếu nhập nào')
            ->columns([
                TextColumn::make('id')->label('Phiếu')->prefix('#'),
                TextColumn::make('hoan_thanh_luc')->label('Nhập kho lúc')->dateTime('d/m/Y H:i', NhaCungCapResource::GIO)->placeholder('—'),
                TextColumn::make('donVi.name')->label('Nơi nhận'),
                TextColumn::make('tong_tien')->label('Tổng tiền')->alignEnd()->formatStateUsing(fn (int $state, PhieuNhapHang $record): string => TienIch::tien($state, OrgUnit::tienTeCua($record->don_vi_id))),
            ]);
    }
}
