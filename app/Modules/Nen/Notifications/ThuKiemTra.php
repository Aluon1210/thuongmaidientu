<?php

namespace App\Modules\Nen\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Thu thu cau hinh may chu thu (the WEB-06). Khong qua hang doi de loi hien ngay tren man hinh. */
class ThuKiemTra extends Notification
{
    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject('Thư thử từ '.config('app.name'))
            ->greeting('Xin chào!')
            ->line('Bạn nhận được thư này nghĩa là máy chủ thư đã cấu hình đúng.');
    }
}
