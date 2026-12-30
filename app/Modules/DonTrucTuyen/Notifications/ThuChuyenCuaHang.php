<?php

namespace App\Modules\DonTrucTuyen\Notifications;

use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Don chuyen sang cua hang khac vi cua hang truoc tu choi (the WEB-12): thu cho khach hoac cho cua hang nhan.
 * Khong dua ly do tu choi vao thu.
 */
class ThuChuyenCuaHang extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(
        public readonly int $donHangId,
        public readonly string $cuaHang,
        public readonly ?float $km,
        public readonly bool $choCuaHang = false,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(object $nguoiNhan): MailMessage
    {
        $don = DonHang::query()->findOrFail($this->donHangId);

        if ($this->choCuaHang) {
            return (new MailMessage)
                ->subject('Đơn chuyển đến '.$don->ma())
                ->greeting('Xin chào,')
                ->line('Đơn '.$don->ma().' được chuyển đến '.$this->cuaHang.' và đang chờ xác nhận.')
                ->line('Tổng tiền: '.TienIch::tien($don->tong_tien, OrgUnit::tienTeCua($don->don_vi_id)))
                ->action('Xem đơn '.$don->ma(), DonHangResource::getUrl('view', ['record' => $don->id], panel: 'admin'));
        }

        $cach = $this->km === null ? '' : ', cách '.number_format($this->km, 1, ',', '.').' km';

        return (new MailMessage)
            ->subject('Đơn '.$don->ma().' đã chuyển cửa hàng')
            ->greeting('Xin chào,')
            ->line('Đơn đã chuyển sang cửa hàng '.$this->cuaHang.$cach.'.')
            ->action('Xem đơn '.$don->ma(), route('don-hang.xem', $don->id));
    }
}
