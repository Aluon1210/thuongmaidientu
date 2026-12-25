<?php

namespace App\Modules\Nen\Filament\Resources\OrgUnits\Pages;

use App\Modules\Nen\Filament\Resources\OrgUnits\OrgUnitResource;
use App\Modules\Nen\Models\OrgUnit;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrgUnit extends EditRecord
{
    protected static string $resource = OrgUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Chu doanh nghiep vuot qua moi policy, nen kiem tra them dieu kien nghiep vu o day.
            DeleteAction::make()
                ->failureNotificationTitle('Không xóa được: đơn vị đã có tồn kho hoặc chứng từ. Hãy tắt "Đang hoạt động".')
                ->visible(fn (OrgUnit $record): bool => $record->canBeDeleted()),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
