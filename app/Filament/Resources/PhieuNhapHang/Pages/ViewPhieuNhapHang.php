<?php

namespace App\Filament\Resources\PhieuNhapHang\Pages;

use App\Actions\NhapHang;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ViewPhieuNhapHang extends ViewRecord
{
    protected static string $resource = PhieuNhapHangResource::class;

    /**
     * Ban phieu nguoi dung dang xem. Nut hien theo luc mo trang, de nguoi bam sau duoc bao
     * thay vi bam ma khong co gi xay ra, va khong ai duyet so chua nhin thay.
     */
    public bool $duocXet = false;

    public string $banDaXem = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->nhoBanDangXem();
    }

    public function getTitle(): string
    {
        return 'Phiếu nhập #'.$this->getRecord()->getKey();
    }

    public function getSubheading(): ?string
    {
        return PhieuNhapHangResource::ghiChuTrangThai($this->phieu());
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->nutXet('duyet')
                ->label('Duyệt')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->requiresConfirmation()
                ->modalDescription('Hàng cộng vào kho và phiếu không sửa được nữa.')
                ->action($this->chay(fn (NhapHang $nhap, User $nguoi, int $id) => $nhap->duyet($nguoi, $id), 'Đã duyệt, hàng đã vào kho.')),
            $this->nutXet('tuChoi')
                ->label('Từ chối')
                ->color('danger')
                ->modalSubmitActionLabel('Từ chối')
                ->modalDescription('Phiếu trở về bản nháp để sửa và gửi lại.')
                ->schema([Textarea::make('ly_do')->label('Lý do')->required()->maxLength(255)])
                ->action($this->chay(fn (NhapHang $nhap, User $nguoi, int $id, array $data) => $nhap->tuChoi($nguoi, $id, $data['ly_do']), 'Đã từ chối, phiếu trở về bản nháp.')),
            EditAction::make()->visible(fn (PhieuNhapHang $record): bool => PhieuNhapHangResource::suaDuoc($record)),
            Action::make('huy')
                ->label('Hủy phiếu')
                ->color('danger')
                ->databaseTransaction(false)
                ->visible(fn (PhieuNhapHang $record): bool => PhieuNhapHangResource::suaDuoc($record))
                ->requiresConfirmation()
                ->modalDescription('Phiếu chuyển thành "Đã hủy", không hoàn thành được nữa.')
                ->action($this->chay(fn (NhapHang $nhap, User $nguoi, int $id) => $nhap->huy($nguoi, $id), 'Đã hủy phiếu.')),
        ];
    }

    private function nutXet(string $ten): Action
    {
        return Action::make($ten)
            // NhapHang tu mo giao dich; nam trong giao dich cua Filament thi khong thu lai duoc.
            ->databaseTransaction(false)
            ->visible(fn (): bool => $this->duocXet);
    }

    private function chay(Closure $goi, string $thanhCong): Closure
    {
        return function (array $data) use ($goi, $thanhCong): void {
            /** @var User $nguoi */
            $nguoi = Auth::user();
            $phieu = $this->phieu();

            try {
                if ((string) $phieu->updated_at !== $this->banDaXem) {
                    throw ValidationException::withMessages(['phieu' => 'Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.']);
                }

                $goi(app(NhapHang::class), $nguoi, $phieu->id, $data);
                Notification::make()->success()->title($thanhCong)->send();
            } catch (ValidationException $loi) {
                Notification::make()->danger()->title($loi->getMessage())->persistent()->send();
            }

            $phieu->refresh();
            $this->nhoBanDangXem();
        };
    }

    private function nhoBanDangXem(): void
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        $this->duocXet = app(NhapHang::class)->duocDuyet($nguoi, $this->phieu());
        $this->banDaXem = (string) $this->phieu()->updated_at;
    }

    private function phieu(): PhieuNhapHang
    {
        /** @var PhieuNhapHang $phieu */
        $phieu = $this->getRecord();

        return $phieu;
    }
}
