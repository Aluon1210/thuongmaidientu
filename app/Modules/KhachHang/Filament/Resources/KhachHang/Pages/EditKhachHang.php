<?php

namespace App\Modules\KhachHang\Filament\Resources\KhachHang\Pages;

use App\Modules\KhachHang\Filament\Resources\KhachHang\KhachHangResource;
use App\Modules\KhachHang\Models\KhachHang;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditKhachHang extends EditRecord
{
    protected static string $resource = KhachHangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()->failureNotificationTitle(fn (KhachHang $record): ?string => $record->lyDoKhongXoa()),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, $data);
        } catch (ValidationException $loi) {
            // Mo hinh bao loi theo ten cot; o cua bieu mau co khoa data.*.
            throw ValidationException::withMessages(collect($loi->errors())->mapWithKeys(fn (array $cau, string $o): array => ["data.{$o}" => $cau])->all());
        }
    }
}
