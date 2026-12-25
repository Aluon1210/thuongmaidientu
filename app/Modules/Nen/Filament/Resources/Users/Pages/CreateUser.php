<?php

namespace App\Modules\Nen\Filament\Resources\Users\Pages;

use App\Modules\Nen\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Tai khoan do quan ly tao thi coi nhu email da xac nhan.
     */
    protected function afterCreate(): void
    {
        $this->record->forceFill(['email_verified_at' => now()])->save();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
