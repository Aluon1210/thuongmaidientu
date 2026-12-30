<?php

namespace App\Filament\Resources\NhaCungCap\RelationManagers;

use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Lich su chi. Phieu chi khong sua duoc; chi chu xoa phieu ghi nham (PhieuChiNhaCungCapPolicy).
 */
class PhieuChiRelationManager extends RelationManager
{
    protected static string $relationship = 'phieuChi';

    protected static ?string $title = 'Phiếu chi';

    protected static ?string $modelLabel = 'phiếu chi';

    protected static ?string $pluralModelLabel = 'phiếu chi';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return NhaCungCapResource::xemCongNo();
    }

    // Nam tren trang xem thi Filament an nut xoa, ke ca voi chu.
    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => PhamViTien::loc($query->with('nguoiTao'), Auth::user()))
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có phiếu chi nào')
            ->columns([
                TextColumn::make('chi_luc')->label('Ngày chi')->dateTime('d/m/Y', NhaCungCapResource::GIO),
                TextColumn::make('so_tien')->label('Số tiền')->alignEnd()->formatStateUsing(fn (int $state): string => TienIch::tien($state, PhamViTien::tienTe(Auth::user()))),
                TextColumn::make('hinh_thuc')->label('Hình thức')->formatStateUsing(fn (string $state): string => PhieuChiNhaCungCap::HINH_THUC[$state] ?? $state),
                TextColumn::make('nguoiTao.name')->label('Người ghi'),
                TextColumn::make('ghi_chu')->label('Ghi chú')->placeholder('—')->wrap(),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->modalDescription('Số còn nợ sẽ tăng lại. Việc xóa được ghi nhật ký.')
                    ->successRedirectUrl(fn (): string => NhaCungCapResource::getUrl('cong-no', ['record' => $this->getOwnerRecord()])),
            ]);
    }
}
