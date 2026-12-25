<?php

namespace App\Modules\HoaDonVanHanh\Support;

/** Du lieu gui cho ben truyen de phat hanh hoac thay the mot hoa don. */
final readonly class YeuCauHoaDon
{
    /** @param list<DongHoaDon> $dong */
    public function __construct(
        public string $maDon,
        public NguoiMuaHoaDon $nguoiMua,
        public array $dong,
        public int $tongTien,
    ) {}
}
