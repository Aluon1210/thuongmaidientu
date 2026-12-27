<?php

namespace App\Modules\HoaDonVanHanh\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Thu su co (the VH-04). Luon gui ngay (ket noi sync): hang doi dung thi thu van phai di.
 * shortcut: yeu cau dang loi cho them thoi gian SMTP, toi da mot lan moi loi moi 15 phut.
 */
class CanhBaoNguoiTruc extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $dong */
    public function __construct(public string $tieuDe, public array $dong)
    {
        $this->onConnection('sync');
    }

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $thu = (new MailMessage)->error()
            ->subject('['.config('app.name').'] '.$this->tieuDe)
            ->greeting($this->tieuDe);

        foreach ($this->dong as $dong) {
            $thu->line($dong);
        }

        return $thu;
    }
}
