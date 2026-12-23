<?php

namespace App\Filament\Resources\PhieuNhapHang\Pages;

use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPhieuNhapHang extends ListRecords
{
    protected static string $resource = PhieuNhapHangResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Lập phiếu nhập')];
    }
}
