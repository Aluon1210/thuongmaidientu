<?php

namespace App\Filament\Resources\PhieuChuyenKho\Pages;

use App\Filament\Resources\PhieuChuyenKho\Pages\Concerns\LuuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Models\PhieuChuyenKho;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreatePhieuChuyenKho extends CreateRecord
{
    use LuuChuyenKho;

    protected static string $resource = PhieuChuyenKhoResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Lưu nháp');
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): PhieuChuyenKho
    {
        return $this->luuPhieu($data);
    }

    protected function getRedirectUrl(): string
    {
        return PhieuChuyenKhoResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
