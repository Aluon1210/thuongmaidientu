<?php

namespace App\Modules\HoaDonVanHanh\Support;

/** Mot dong hang tren hoa don: HD-02/HD-03 doc tu chi_tiet_don_hang. */
final readonly class DongHoaDon
{
    public function __construct(
        public string $tenHang,
        public int $soLuong,
        public int $donGia,
        public string $thueSuat,
    ) {}
}
