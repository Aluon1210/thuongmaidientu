<?php

namespace App\Modules\DonTrucTuyen\Notifications;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\GuiThu;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Thu bao khach tinh trang don truc tuyen (the WEB-06). Khong dua gia von, ly do huy hay ghi chu cua cua hang vao thu.
 */
class ThuTinhTrangDon extends Notification implements ShouldQueue
{
    use Queueable;

    /** Trang thai co gui thu => [tieu de, cau dau]. Trang thai khac (giao khong thanh) khong gui. */
    private const NOI_DUNG = [
        'cho_xac_nhan' => ['Đã nhận đơn', 'Chúng tôi đã nhận đơn của bạn. Cửa hàng sẽ xác nhận rồi giao hàng.'],
        'dang_giao' => ['Đang giao đơn', 'Đơn của bạn đang được giao.'],
        'hoan_thanh' => ['Đã giao đơn', 'Đơn của bạn đã giao xong. Cảm ơn bạn đã mua hàng.'],
        'da_huy' => ['Đã hủy đơn', 'Đơn của bạn đã được hủy.'],
    ];

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600];

    private function __construct(public readonly int $donHangId, public readonly string $trangThai)
    {
        $this->afterCommit();
    }

    /**
     * Goi sau khi giao dich da xong, moi lan doi trang thai mot lan. Hang doi hay may chu thu hong thi chi ghi nhat ky.
     * Trang thai do noi goi dua vao, khong doc lai: don co the vua doi tiep.
     */
    public static function gui(int $donHangId, string $trangThai): void
    {
        rescue(function () use ($donHangId, $trangThai): void {
            if (! isset(self::NOI_DUNG[$trangThai])) {
                return;
            }

            $khach = User::query()
                ->whereIn('id', DonHang::query()->whereKey($donHangId)->where('kenh', 'truc_tuyen')->select('nguoi_tao_id'))
                ->get();
            GuiThu::toi($khach, new self($donHangId, $trangThai));
        });
    }

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $khach): MailMessage
    {
        $don = DonHang::query()->with('chiTiet')->findOrFail($this->donHangId);
        [$tieuDe, $cauDau] = self::NOI_DUNG[$this->trangThai];

        $thu = (new MailMessage)
            ->subject($tieuDe.' '.$don->ma())
            ->greeting('Xin chào '.self::chu($khach->name).',')
            ->line($cauDau);

        // Hang bao hanh moi may mot dong: gop lai theo ten.
        foreach ($don->chiTiet->groupBy('ten_hang') as $ten => $dong) {
            $thu->line('- '.self::chu((string) $ten).' × '.$dong->sum('so_luong'));
        }

        return $thu
            ->line('Tổng tiền: '.TienIch::tien($don->tong_tien, OrgUnit::tienTeCua($don->don_vi_id)))
            ->action('Xem đơn '.$don->ma(), route('don-hang.xem', $don->id));
    }

    /** Ten do nguoi dung go: thu dung Markdown nen phai vo hieu ky hieu, tranh chen lien ket. */
    private static function chu(string $chu): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+!|~<>])/', '\\\\$1', Str::squish($chu));
    }
}
