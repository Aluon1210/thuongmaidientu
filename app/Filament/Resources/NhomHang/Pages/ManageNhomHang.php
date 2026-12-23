<?php

namespace App\Filament\Resources\NhomHang\Pages;

use App\Filament\Resources\NhomHang\NhomHangResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageNhomHang extends ManageRecords
{
    protected static string $resource = NhomHangResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
