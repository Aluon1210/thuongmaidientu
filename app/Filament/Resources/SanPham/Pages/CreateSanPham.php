<?php

namespace App\Filament\Resources\SanPham\Pages;

use App\Filament\Resources\SanPham\Pages\Concerns\LuuSanPham;
use App\Filament\Resources\SanPham\SanPhamResource;
use App\Models\SanPham;
use Filament\Resources\Pages\CreateRecord;

class CreateSanPham extends CreateRecord
{
    use LuuSanPham;

    protected static string $resource = SanPhamResource::class;

    protected static ?string $title = 'Thêm sản phẩm mới';

    private function luu(): void
    {
        $this->create();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->kiemMoTa($data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->record instanceof SanPham ? $this->thongBaoDaLuu($this->record) : null;
    }
}
