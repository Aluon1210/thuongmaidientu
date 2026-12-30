<?php

namespace App\Modules\KhachHang\Notifications;

use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;

/**
 * Thu tri an khach: cam on mua hang tai quay, dat moc diem, sinh nhat. Gui qua GuiThuTriAn.
 * Thu nao cung co lien ket ngung nhan (Nghi dinh 91/2020 ve thu quang cao).
 */
class ThuTriAn extends Notification implements ShouldQueue
{
    use Queueable;

    public const CAM_ON = 'cam_on';

    public const DAT_MOC = 'dat_moc';

    public const SINH_NHAT = 'sinh_nhat';

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600];

    /**
     * @param  array<string, int|string>  $chiTiet  ma_don, tong_tien, cua_hang, diem_cong, diem, moc tuy loai thu
     */
    public function __construct(public readonly int $khachHangId, public readonly string $loai, public readonly array $chiTiet = [])
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $khach = KhachHang::query()->findOrFail($this->khachHangId);
        $c = $this->chiTiet;
        $so = fn (string $khoa): string => number_format((int) ($c[$khoa] ?? 0), 0, ',', '.');
        $ngung = URL::signedRoute('thu.ngung-nhan', $khach->id);

        $thu = (new MailMessage)->greeting('Xin chào '.self::chu($khach->ten).',');
        $thu = match ($this->loai) {
            self::CAM_ON => $thu->subject('Cảm ơn bạn đã mua hàng')
                ->line('Cảm ơn bạn đã mua hàng tại '.self::chu((string) ($c['cua_hang'] ?? '')).'.')
                ->line('Đơn '.($c['ma_don'] ?? '').': '.TienIch::tien((int) ($c['tong_tien'] ?? 0), (string) ($c['tien_te'] ?? 'VND')).'.'),
            self::DAT_MOC => $thu->subject('Bạn đã đạt '.$so('moc').' điểm')
                ->line('Cảm ơn bạn đã luôn đồng hành cùng chúng tôi. Bạn vừa đạt mốc **'.$so('moc').' điểm**.'),
            default => $thu->subject('Chúc mừng sinh nhật!')
                ->line('Chúc bạn một ngày sinh nhật thật vui và nhiều sức khỏe. Cảm ơn bạn đã luôn tin dùng sản phẩm của chúng tôi.'),
        };

        if ((int) ($c['diem_cong'] ?? 0) > 0) {
            $thu->line('Bạn được cộng '.$so('diem_cong').' điểm.');
        }
        if (isset($c['diem'])) {
            $thu->line('Điểm hiện có: **'.$so('diem').'**.');
        }

        return $thu
            ->action('Ghé cửa hàng', route('cua-hang'))
            ->line('Không muốn nhận thư này nữa? [Ngừng nhận thư]('.$ngung.')')
            ->withSymfonyMessage(fn (Email $email) => $email->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$ngung.'>'));
    }

    /** Ten do nguoi dung go: thu dung Markdown nen phai vo hieu ky hieu, tranh chen lien ket. */
    private static function chu(string $chu): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+!|~<>])/', '\\\\$1', Str::squish($chu));
    }
}
