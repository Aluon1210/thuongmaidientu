<?php

namespace App\Filament\Resources\NhaCungCap\Pages;

use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageNhaCungCap extends ManageRecords
{
    protected static string $resource = NhaCungCapResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
