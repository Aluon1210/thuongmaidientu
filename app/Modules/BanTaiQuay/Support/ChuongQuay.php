<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Actions\QuyTacDuyet;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Chuong bao nguoi duyet ve mot don tai quay: huy don (QUAY-08), hoan tien mat cho duyet.
 */
class ChuongQuay
{
    /**
     * Goi sau giao dich: gui loi khong duoc lam hong viec da luu.
     * sendNow: thong bao cua Filament mac dinh vao hang doi, du an chua chay tien trinh hang doi.
     */
    public static function bao(DonHang $don, string $viec, string $noiDung, int $khongNhan, string $trang = 'tra-cuu-hoa-don', string $nut = 'Tra cứu hóa đơn'): void
    {
        rescue(function () use ($don, $viec, $noiDung, $khongNhan, $trang, $nut): void {
            NotificationFacade::sendNow(app(QuyTacDuyet::class)->nguoiNhanBao($don->donVi, [$khongNhan]), Notification::make()
                ->title($viec.' · '.$don->ma())
                ->body($don->donVi->name.' · '.$noiDung)
                ->actions([Action::make('xem')->label($nut)->url(route('filament.admin.pages.'.$trang))->markAsRead()])
                ->toDatabase());
        });
    }
}
