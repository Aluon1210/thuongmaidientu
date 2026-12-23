<?php

namespace App\Filament\Resources\Anh\Pages;

use App\Filament\Resources\Anh\AnhResource;
use App\Models\Anh;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class ManageAnh extends ManageRecords
{
    protected static string $resource = AnhResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('taiLen')
                ->label('Tải ảnh lên')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalSubmitActionLabel('Lưu vào kho')
                ->authorize(fn (): bool => Gate::allows('create', Anh::class))
                ->schema([
                    AnhResource::oTaiTep()->multiple()->maxFiles(10),
                    AnhResource::chonAlbum(),
                ])
                ->action(function (array $data): void {
                    foreach ($data['tep'] as $tep) {
                        Anh::taoTuTep($tep, ten: $data['ten_goc'][$tep] ?? null, album: $data['album_anh_id'] ?? null);
                    }
                })
                ->successNotificationTitle('Đã tải ảnh vào kho.'),
        ];
    }
}
