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

    /** Tra cuu hoa don dang co hieu luc cua mot don hang; null neu chua gui lan nao. */
    public function tra(string $maDon): ?KetQuaHoaDon;

    /**
     * Phat hanh hoa don thay the, noi ve $soHoaDonGoc (UC-902: tra hang, huy don). Luon ra so
     * moi, ke ca khi $yeuCau->maDon trung voi don da gui o gui(); tu choi neu $soHoaDonGoc chua
     * tung phat hanh. Goi lai dung mot yeu cau thay the (cung $soHoaDonGoc va $yeuCau->maDon)
     * tra ve dung hoa don thay the da co, khong ra so thu ba.
     */
    public function thayThe(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon;

    /**
     * Phat hanh hoa don dieu chinh cho $soHoaDonGoc (HD-03): dong va tong tien la phan chenh lech (am khi
     * giam), hoa don goc van con hieu luc. $yeuCau->maDon la ma tham chieu rieng cua lan dieu chinh; goi
     * lai cung cap ($soHoaDonGoc, maDon) khong ra so moi. Tu choi neu $soHoaDonGoc chua tung phat hanh.
     */
    public function dieuChinh(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon;
}
