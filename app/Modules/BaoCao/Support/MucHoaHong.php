<?php

namespace App\Modules\BaoCao\Support;

/** Mot muc hoa hong dang ap dung cho mot san pham tai mot ngay (BC-07). */
final readonly class MucHoaHong
{
    public function __construct(
        public KieuHoaHong $kieu,
        public int $muc,
    ) {}

    public static function khong(): self
    {
        return new self(KieuHoaHong::PhanTram, 0);
    }
}
