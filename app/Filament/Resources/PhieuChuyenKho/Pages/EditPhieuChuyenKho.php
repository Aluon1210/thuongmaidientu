<?php

namespace App\Filament\Resources\PhieuChuyenKho\Pages;

use App\Filament\Resources\PhieuChuyenKho\Pages\Concerns\LuuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Models\ChiTietPhieuChuyenKho;
use App\Models\PhieuChuyenKho;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPhieuChuyenKho extends EditRecord
{
    use LuuChuyenKho;

    protected static string $resource = PhieuChuyenKhoResource::class;

    public function mount(int|string $record): void
    {
        /** @var PhieuChuyenKho $phieu */
        $phieu = $this->resolveRecord($record);

        // Khong phai nhap cua minh thi chi xem (chu vuot qua quy tac phan quyen).
        if (! PhieuChuyenKhoResource::suaDuoc($phieu) && PhieuChuyenKhoResource::canView($phieu)) {
            $this->record = $phieu;
            $this->redirect(PhieuChuyenKhoResource::getUrl('view', ['record' => $phieu]));

            return;
        }

        parent::mount($record);
    }

    public function getTitle(): string
    {
        return 'Sửa phiếu chuyển #'.$this->getRecord()->getKey();
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Lưu nháp');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var PhieuChuyenKho $phieu */
        $phieu = $this->getRecord();

        $data['dong'] = $phieu->chiTiet()->get()->map(fn (ChiTietPhieuChuyenKho $d): array => [
            'bien_the_id' => $d->bien_the_id,
            'so_luong' => $d->so_luong,
        ])->all();

        return $data;
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->luuPhieu($data, (int) $record->getKey());
    }

    protected function getRedirectUrl(): string
    {
        return PhieuChuyenKhoResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
