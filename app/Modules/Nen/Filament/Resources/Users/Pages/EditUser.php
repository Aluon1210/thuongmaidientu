<?php

namespace App\Modules\Nen\Filament\Resources\Users\Pages;

use App\Modules\Nen\Filament\Resources\Users\UserResource;
use App\Modules\Nen\Models\StaffAssignment;
use App\Modules\Nen\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

/**
 * @property User $record
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Chi de xoa tai khoan tao nham. Nhan vien nghi viec thi tat "Dang lam viec".
            DeleteAction::make()
                ->failureNotificationTitle('Không xóa được: nhân viên đã có đơn hàng hoặc chứng từ. Hãy tắt "Đang làm việc".')
                ->visible(fn (User $record): bool => ! $record->is(Auth::user())),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // so_cccd nam trong $hidden cua User nen khong co san trong $data.
        $data['so_cccd'] = $this->record->so_cccd;
        $data['assignments'] = $this->record->assignments
            ->map(fn (StaffAssignment $assignment): array => [
                'org_unit_id' => $assignment->org_unit_id,
                'role_id' => $assignment->role_id,
            ])
            ->all();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
