<?php

namespace App\Modules\KhachHang\Notifications;

use App\Modules\Nen\Support\SoDienThoai;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Ma 6 so de gan so dien thoai vao tai khoan (the WEB-07).
 */
class MaXacMinhSo extends Notification
{
    public function __construct(public readonly string $ma, public readonly string $so) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject('Mã xác minh số điện thoại')
            ->greeting('Xin chào!')
            ->line('Mã để gắn số '.SoDienThoai::hien($this->so).' vào tài khoản của bạn:')
            ->line("**{$this->ma}**")
            ->line('Mã có hiệu lực trong 5 phút. Không đưa mã này cho ai.')
            ->line('Nếu bạn không yêu cầu, hãy bỏ qua thư này.');
    }
}
