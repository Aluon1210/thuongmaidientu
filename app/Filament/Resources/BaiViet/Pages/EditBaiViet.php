<?php

namespace App\Filament\Resources\BaiViet\Pages;

use App\Filament\Resources\BaiViet\BaiVietResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditBaiViet extends EditRecord
{
    protected static string $resource = BaiVietResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Bỏ vào thùng rác'),
            RestoreAction::make()->label('Khôi phục'),
        ];
    }
}
