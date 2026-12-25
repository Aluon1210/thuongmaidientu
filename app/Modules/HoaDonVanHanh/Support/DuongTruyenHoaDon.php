<?php

namespace App\Modules\HoaDonVanHanh\Support;

/**
 * Mot cua duy nhat de goi ben truyen hoa don dien tu (UC-901, UC-902). Doi nha cung cap chi
 * doi lop cai dat giao dien nay (xem config/services.php), khong sua noi goi.
 */
interface DuongTruyenHoaDon
{
    /** Phat hanh hoa don moi cho mot don hang. Goi lai cung maDon KHONG duoc ra so moi. */
    public function gui(YeuCauHoaDon $yeuCau): KetQuaHoaDon;

    /** Tra cuu hoa don da phat hanh cua mot don hang; null neu chua gui lan nao. */
    public function tra(string $maDon): ?KetQuaHoaDon;

    /** Phat hanh hoa don thay the, noi ve $soHoaDonGoc (UC-902: tra hang, huy don). */
    public function thaySo(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon;
}
