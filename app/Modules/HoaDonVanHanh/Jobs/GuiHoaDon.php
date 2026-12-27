<?php

namespace App\Modules\HoaDonVanHanh\Jobs;

use App\Modules\HoaDonVanHanh\Actions\LapHoaDon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GuiHoaDon implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $hoaDonId) {}

    public function handle(LapHoaDon $lap): void
    {
        $lap->gui($this->hoaDonId);
    }
}
