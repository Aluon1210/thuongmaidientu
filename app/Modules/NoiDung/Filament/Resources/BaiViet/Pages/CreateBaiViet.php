<?php

namespace App\Modules\NoiDung\Filament\Resources\BaiViet\Pages;

use App\Modules\NoiDung\Filament\Resources\BaiViet\BaiVietResource;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\Concerns\LuuBaiVietForm;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBaiViet extends CreateRecord
{
    use LuuBaiVietForm;

    protected static string $resource = BaiVietResource::class;

    protected static bool $canCreateAnother = false;

    protected ?bool $hasUnsavedDataChangesAlert = true;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->ghiBai(null, $data);
    }

    private function luuBai(): void
    {
        $this->create();
    }

    protected function getRedirectUrl(): string
    {
        return BaiVietResource::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->thongBaoBai();
    }
}
