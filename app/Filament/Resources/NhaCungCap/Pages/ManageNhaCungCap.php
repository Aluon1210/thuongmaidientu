<?php

namespace App\Filament\Resources\NhaCungCap\Pages;

use App\Filament\Concerns\CoChonNuoc;
use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageNhaCungCap extends ManageRecords
{
    use CoChonNuoc;

    protected static string $resource = NhaCungCapResource::class;

    protected function getHeaderActions(): array
    {
        return NhaCungCapResource::xemCongNo() ? [$this->chonNuoc(), CreateAction::make()] : [CreateAction::make()];
    }
}
