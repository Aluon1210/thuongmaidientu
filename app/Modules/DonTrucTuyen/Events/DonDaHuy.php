<?php

namespace App\Modules\DonTrucTuyen\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Don da thu tien vua bi huy (the KH-05). Phat trong giao dich huy, sau khi don da luu: lop nghe chay ngay,
 * lop nghe bao loi thi don khong bi huy. Don truc tuyen chua hoan thanh ma huy thi khong phat.
 */
class DonDaHuy
{
    use Dispatchable;

    public function __construct(public readonly int $donHangId) {}
}
