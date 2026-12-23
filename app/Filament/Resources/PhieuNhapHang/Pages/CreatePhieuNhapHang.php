<?php

namespace App\Filament\Resources\PhieuNhapHang\Pages;

use App\Filament\Resources\PhieuNhapHang\Pages\Concerns\LapPhieu;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\PhieuNhapHang;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreatePhieuNhapHang extends CreateRecord
{
    use LapPhieu;

    protected static string $resource = PhieuNhapHangResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Lưu nháp');
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): PhieuNhapHang
    {
        return $this->luuPhieu($data);
    }

    protected function getRedirectUrl(): string
    {
        return PhieuNhapHangResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
