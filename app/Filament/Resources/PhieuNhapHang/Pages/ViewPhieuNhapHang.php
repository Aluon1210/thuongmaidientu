<?php

namespace App\Filament\Resources\PhieuNhapHang\Pages;

use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\PhieuNhapHang;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPhieuNhapHang extends ViewRecord
{
    protected static string $resource = PhieuNhapHangResource::class;

    public function getTitle(): string
    {
        return 'Phiếu nhập #'.$this->getRecord()->getKey();
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->visible(fn (PhieuNhapHang $record): bool => PhieuNhapHangResource::suaDuoc($record)),
        ];
    }
}
