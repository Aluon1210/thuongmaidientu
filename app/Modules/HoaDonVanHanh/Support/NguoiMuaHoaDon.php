<?php

namespace App\Modules\HoaDonVanHanh\Support;

/** Thong tin nguoi mua tren hoa don. Khach le khong co ma so thue, chi can ten. */
final readonly class NguoiMuaHoaDon
{
    public function __construct(
        public string $ten,
        public ?string $maSoThue = null,
        public ?string $diaChi = null,
        public ?string $email = null,
    ) {}
}
