<?php

namespace App\Filament\Resources\BaiViet\Pages;

use App\Filament\Resources\BaiViet\BaiVietResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBaiViet extends CreateRecord
{
    protected static string $resource = BaiVietResource::class;

    protected static bool $canCreateAnother = false;
}
