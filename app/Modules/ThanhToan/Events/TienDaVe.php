<?php

namespace App\Modules\ThanhToan\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Vua ghi mot khoan tien ve co ma don hoac ma gio (the WEB-03). Phat sau khi da luu, ngoai giao dich.
 */
class TienDaVe
{
    use Dispatchable;

    public function __construct(public readonly int $tienVeId) {}
}
