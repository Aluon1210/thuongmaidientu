<?php

namespace App\Filament\Resources\SanPham\Pages;

use App\Filament\Resources\SanPham\SanPhamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSanPham extends ListRecords
{
    protected static string $resource = SanPhamResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
