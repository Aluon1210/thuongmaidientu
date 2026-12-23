<?php

namespace App\Filament\Resources\AlbumAnh\Pages;

use App\Filament\Resources\AlbumAnh\AlbumAnhResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAlbumAnh extends ManageRecords
{
    protected static string $resource = AlbumAnhResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
