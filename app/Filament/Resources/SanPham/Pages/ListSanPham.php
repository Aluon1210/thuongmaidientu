<?php

namespace App\Filament\Resources\SanPham\Pages;

use App\Filament\Resources\SanPham\SanPhamResource;
use App\Modules\SanPham\Filament\Pages\NhapSanPhamTuTep;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSanPham extends ListRecords
{
    protected static string $resource = SanPhamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('nhapTuTep')
                ->label('Nhập từ tệp')
                ->color('gray')
                ->visible(fn (): bool => NhapSanPhamTuTep::canAccess())
                ->url(SanPhamResource::getUrl('nhap-tu-tep')),
            CreateAction::make(),
        ];
    }
}
