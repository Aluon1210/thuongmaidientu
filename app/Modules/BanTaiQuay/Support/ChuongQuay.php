<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Actions\QuyTacDuyet;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Chuong bao nguoi duyet ve mot don tai quay: giam gia vuot muc (QUAY-07), huy don (QUAY-08).
 */
class ChuongQuay
{
    /**
     * Goi sau giao dich: gui loi khong duoc lam hong viec da luu.
     * sendNow: thong bao cua Filament mac dinh vao hang doi, du an chua chay tien trinh hang doi.
     */
    public static function bao(DonHang $don, string $viec, string $noiDung, int $khongNhan): void
    {
        rescue(function () use ($don, $viec, $noiDung, $khongNhan): void {
            NotificationFacade::sendNow(app(QuyTacDuyet::class)->nguoiNhanBao($don->donVi, [$khongNhan]), Notification::make()
                ->title($viec.' · '.$don->ma())
                ->body($don->donVi->name.' · '.$noiDung)
                ->actions([Action::make('xem')->label('Tra cứu hóa đơn')->url(route('filament.admin.pages.tra-cuu-hoa-don'))->markAsRead()])
                ->toDatabase());
        });
    }
}
