<?php

namespace App\Modules\KhachHang\Filament\Resources\KhachHang\Pages;

use App\Modules\KhachHang\Filament\Resources\KhachHang\KhachHangResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewKhachHang extends ViewRecord
{
    protected static string $resource = KhachHangResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
