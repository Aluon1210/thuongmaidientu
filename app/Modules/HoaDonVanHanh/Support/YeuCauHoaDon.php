<?php

namespace App\Modules\HoaDonVanHanh\Support;

use Carbon\CarbonInterface;

/** Du lieu gui cho ben truyen de phat hanh, dieu chinh hoac thay the mot hoa don. */
final readonly class YeuCauHoaDon
{
    /** @param list<DongHoaDon> $dong */
    public function __construct(
        public string $maDon,
        public NguoiMuaHoaDon $nguoiMua,
        public array $dong,
        public int $tongTien,
        // Tham chieu hoa don bi dieu chinh hoac thay the (ky hieu, so, ngay); so truyen rieng o ham goi.
        public ?string $kyHieuGoc = null,
        public ?CarbonInterface $ngayGoc = null,
    ) {}
}
