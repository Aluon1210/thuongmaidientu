<?php

namespace App\Modules\BaoHanh\Filament\Resources\Pages;

use App\Modules\BaoHanh\Actions\XuLyBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\PhieuBaoHanhResource;
use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use App\Modules\BaoHanh\Policies\PhieuBaoHanhPolicy;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewPhieuBaoHanh extends ViewRecord
{
    protected static string $resource = PhieuBaoHanhResource::class;

    public function getTitle(): string
    {
        return 'Bảo hành '.$this->phieu()->ma();
    }

    private function phieu(): PhieuBaoHanh
    {
        /** @var PhieuBaoHanh $phieu */
        $phieu = $this->getRecord();

        return $phieu;
    }

    protected function getHeaderActions(): array
    {
        $duocXuLy = fn (): bool => app(PhieuBaoHanhPolicy::class)->xuLy(PhieuBaoHanhResource::nguoi(), $this->phieu());

        return [
            Action::make('phanCong')->label('Phân công')->databaseTransaction(false)
                ->visible(fn (): bool => $this->phieu()->trang_thai === 'tiep_nhan' && $duocXuLy() && PhieuBaoHanhResource::nguoi()->activeRole()?->name !== 'Kỹ thuật viên')
                ->schema([Select::make('nguoi_phu_trach_id')->label('Kỹ thuật viên')->options(fn (): array => PhieuBaoHanhResource::kyThuatVien($this->phieu()->don_vi_id))->required()])
                ->action(fn (array $data) => $this->chay('phanCong', (int) $data['nguoi_phu_trach_id'])),
            Action::make('batDau')->label('Bắt đầu xử lý')->databaseTransaction(false)
                ->visible(fn (): bool => $this->phieu()->trang_thai === 'tiep_nhan' && $this->phieu()->nguoi_phu_trach_id !== null && $duocXuLy())
                ->requiresConfirmation()->action(fn () => $this->chay('batDau')),
            Action::make('choTra')->label('Hoàn tất, chờ trả')->databaseTransaction(false)
                ->visible(fn (): bool => $this->phieu()->trang_thai === 'dang_xu_ly' && $duocXuLy())
                ->schema([Textarea::make('ket_qua_xu_ly')->label('Kết quả thông báo cho khách')->required()->maxLength(5000)])
                ->action(fn (array $data) => $this->chay('choTra', (string) $data['ket_qua_xu_ly'])),
            Action::make('traMay')->label('Bàn giao máy')->databaseTransaction(false)->color('success')
                ->visible(fn (): bool => $this->phieu()->trang_thai === 'cho_tra' && app(PhieuBaoHanhPolicy::class)->traMay(PhieuBaoHanhResource::nguoi(), $this->phieu()))
                ->schema([TextInput::make('ten_nguoi_nhan_lai')->label('Người nhận lại máy')->required()->maxLength(255)])
                ->action(fn (array $data) => $this->chay('traMay', (string) $data['ten_nguoi_nhan_lai'])),
        ];
    }

    /** @param  'phanCong'|'batDau'|'choTra'|'traMay'  $viec */
    private function chay(string $viec, int|string|null $giaTri = null): void
    {
        $action = app(XuLyBaoHanh::class);
        $nguoi = PhieuBaoHanhResource::nguoi();
        $id = $this->phieu()->id;
        try {
            match ($viec) {
                'phanCong' => $action->phanCong($nguoi, $id, (int) $giaTri),
                'batDau' => $action->batDau($nguoi, $id),
                'choTra' => $action->choTra($nguoi, $id, (string) $giaTri),
                'traMay' => $action->traMay($nguoi, $id, (string) $giaTri),
            };
            Notification::make()->success()->title('Đã cập nhật phiếu bảo hành')->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->persistent()->send();
        }
        $this->phieu()->refresh();
    }
}
