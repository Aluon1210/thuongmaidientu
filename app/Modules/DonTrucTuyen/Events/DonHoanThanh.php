<?php

namespace App\Modules\DonTrucTuyen\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Don quay hoac don truc tuyen vua hoan thanh (the KH-02). Phat trong giao dich hoan thanh, sau khi don da luu:
 * lop nghe chay ngay (khong qua hang doi), lop nghe bao loi thi ca don bi huy theo.
 */
class DonHoanThanh
{
    use Dispatchable;

    public function __construct(public readonly int $donHangId) {}
}
