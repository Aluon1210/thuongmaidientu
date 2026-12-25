<?php

namespace App\Modules\NoiDung\Filament\Resources\ChuyenMuc\Pages;

use App\Modules\NoiDung\Filament\Resources\ChuyenMuc\ChuyenMucResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageChuyenMuc extends ManageRecords
{
    protected static string $resource = ChuyenMucResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
