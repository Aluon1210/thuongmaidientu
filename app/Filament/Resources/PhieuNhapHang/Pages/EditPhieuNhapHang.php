<?php

namespace App\Filament\Resources\PhieuNhapHang\Pages;

use App\Actions\NhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\Concerns\LapPhieu;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\ChiTietPhieuNhapHang;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\TienIch;
use App\Support\ChoDuyet;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditPhieuNhapHang extends EditRecord
{
    use LapPhieu;

    protected static string $resource = PhieuNhapHangResource::class;

    public function mount(int|string $record): void
    {
        $phieu = $this->resolveRecord($record);

        // Phieu da hoan thanh chi xem, ke ca voi chu (chu vuot qua quy tac phan quyen).
        if ($phieu->getAttribute('trang_thai') !== 'ban_nhap' && PhieuNhapHangResource::canView($phieu)) {
            $this->record = $phieu;
            $this->redirect(PhieuNhapHangResource::getUrl('view', ['record' => $phieu]));

            return;
        }

        parent::mount($record);
    }

    public function getTitle(): string
    {
        return 'Sửa phiếu nhập #'.$this->getRecord()->getKey();
    }

    public function getSubheading(): ?string
    {
        /** @var PhieuNhapHang $phieu */
        $phieu = $this->getRecord();

        return PhieuNhapHangResource::ghiChuTrangThai($phieu);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('hoanThanh')
                ->label('Hoàn thành')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->requiresConfirmation()
                ->modalDescription(function (): string {
                    $hanMuc = app(BusinessSettings::class)->purchase_approval_amount;

                    return array_sum(PhieuNhapHangResource::tamTinh($this->data['dong'] ?? [])) > $hanMuc
                        ? 'Tổng tiền vượt hạn mức '.TienIch::tien($hanMuc).': phiếu được lưu và chuyển chờ duyệt, hàng chưa vào kho, không sửa được cho tới khi bị từ chối.'
                        : 'Phiếu được lưu theo màn hình hiện tại, hàng cộng vào kho và phiếu không sửa được nữa.';
                })
                // NhapHang tu mo giao dich; nam trong giao dich cua Filament thi khong thu lai duoc.
                ->databaseTransaction(false)
                ->action(function (Action $action): void {
                    try {
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    } catch (ValidationException $loi) {
                        $this->setErrorBag($loi->validator->errors());
                        $action->cancel();
                    }

                    try {
                        $phieu = app(NhapHang::class)->hoanThanh($this->nguoi(), (int) $this->getRecord()->getKey());
                        ChoDuyet::bao($phieu);
                        $phieu->trang_thai === 'cho_duyet'
                            ? Notification::make()->warning()->title('Phiếu vượt hạn mức, đã chuyển chờ duyệt. Hàng chưa vào kho.')->send()
                            : Notification::make()->success()->title('Đã nhập hàng vào kho.')->send();
                    } catch (ValidationException $loi) {
                        Notification::make()->danger()->title($loi->getMessage())->send();
                        $action->cancel();
                    }

                    $this->redirect(PhieuNhapHangResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var PhieuNhapHang $phieu */
        $phieu = $this->getRecord();

        $xemGia = PhieuNhapHangResource::xemGia($phieu);
        if (! $xemGia) {
            // Du lieu bieu mau duoc gui ve trinh duyet.
            unset($data['tong_tien'], $data['tien_thue']);
        }

        $data['dong'] = $phieu->chiTiet()->with('bienThe.sanPham')->get()->map(fn (ChiTietPhieuNhapHang $d): array => [
            'bien_the_id' => $d->bien_the_id,
            'ten' => PhieuNhapHangResource::tenHang($d->bienThe),
            'so_luong' => $d->so_luong,
            'gia_nhap' => $xemGia ? $d->gia_nhap : null,
            'thue_suat' => $d->thue_suat,
        ])->all();

        return $data;
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->luuPhieu($data, (int) $record->getKey());
    }
}
