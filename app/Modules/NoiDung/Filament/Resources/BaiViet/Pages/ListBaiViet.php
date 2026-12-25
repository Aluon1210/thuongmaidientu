<?php

namespace App\Modules\NoiDung\Filament\Resources\BaiViet\Pages;

use App\Modules\NoiDung\Filament\Resources\BaiViet\BaiVietResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBaiViet extends ListRecords
{
    protected static string $resource = BaiVietResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Soạn bài')];
    }
}
