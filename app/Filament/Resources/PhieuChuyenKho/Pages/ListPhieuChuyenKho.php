<?php

namespace App\Filament\Resources\PhieuChuyenKho\Pages;

use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPhieuChuyenKho extends ListRecords
{
    protected static string $resource = PhieuChuyenKhoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Lập phiếu chuyển')];
    }
}
