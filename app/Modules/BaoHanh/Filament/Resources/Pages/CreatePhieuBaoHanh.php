<?php

namespace App\Modules\BaoHanh\Filament\Resources\Pages;

use App\Modules\BaoHanh\Actions\XuLyBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\PhieuBaoHanhResource;
use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePhieuBaoHanh extends CreateRecord
{
    protected static string $resource = PhieuBaoHanhResource::class;

    protected static bool $canCreateAnother = false;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): PhieuBaoHanh
    {
        try {
            return app(XuLyBaoHanh::class)->tiepNhan(PhieuBaoHanhResource::nguoi(), $data);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn (array $loi, string $o): array => ['data.'.$o => $loi])->all());
        }
    }

    protected function getRedirectUrl(): string
    {
        return PhieuBaoHanhResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
