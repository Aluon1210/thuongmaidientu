<?php

namespace App\Filament\Resources\PhieuChuyenKho\Pages;

use App\Filament\Pages\DuTruNhap;
use App\Filament\Resources\PhieuChuyenKho\Pages\Concerns\LuuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\PhieuChuyenKho;
use App\Models\TonKho;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreatePhieuChuyenKho extends CreateRecord
{
    use LuuChuyenKho;

    protected static string $resource = PhieuChuyenKhoResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * Mo tu khoi "Het va sap het hang": ?den=&hang=&so= dien san noi nhan, mat hang, so luong; nap
     * san noi gui con nhieu hang nhat. Chi la goi y, luu van qua ChuyenKho kiem tra pham vi va ton.
     */
    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        // Tu trang du tru nhap (KHO-16): noi nhan va cac dong nam trong phien, dung mot lan.
        $duTru = request()->query('du_tru') === null ? null : session()->pull(DuTruNhap::PHIEN);
        if (is_array($duTru)) {
            $this->form->fill($duTru);
            $this->callHook('afterFill');

            return;
        }

        $den = filter_var(request()->query('den'), FILTER_VALIDATE_INT);
        $hang = filter_var(request()->query('hang'), FILTER_VALIDATE_INT);

        if ($den === false || $hang === false) {
            $this->form->fill();
        } else {
            $this->form->fill([
                'tu_don_vi_id' => TonKho::query()->where('bien_the_id', $hang)->where('so_luong', '>', 0)
                    ->where('don_vi_id', '<>', $den)
                    ->whereIn('don_vi_id', array_keys(PhieuNhapHangResource::noiNhan()))
                    ->orderByDesc('so_luong')
                    ->value('don_vi_id'),
                'den_don_vi_id' => $den,
                'dong' => [[
                    'bien_the_id' => $hang,
                    'so_luong' => min(1_000_000, max(1, (int) filter_var(request()->query('so'), FILTER_VALIDATE_INT))),
                ]],
            ]);
        }

        $this->callHook('afterFill');
    }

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
