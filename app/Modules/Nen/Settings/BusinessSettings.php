<?php

namespace App\Modules\Nen\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Cai dat van hanh, chu doanh nghiep chinh trong /admin (trang "Cài đặt").
 * Cac giai doan sau doc gia tri o day: app(BusinessSettings::class)->discount_approval_percent.
 * Tien tinh bang dong (VND), khong co phan le.
 */
class BusinessSettings extends Settings
{
    public const TAM_NGUNG = 'Trang web đang tạm ngừng nhận đơn trực tuyến.';

    /** Mac dinh tat: may chu that chi nhan don khi chu bat. */
    public bool $nhan_don_truc_tuyen = false;

    /** So khach goi khi can ho tro (WEB-20), hien o chan trang web. Trong la khong hien. */
    public ?string $so_dien_thoai_ho_tro = null;

    /** Cua hang cach noi giao tu chung nay km tro len thi khong giao. */
    public int $ban_kinh_giao_km = 100;

    /** Don truc tuyen cho xac nhan qua so phut nay thi nhac cua hang. */
    public int $phut_nhac_don_cho = 60;

    /** Tai khoan cong ty nhan chuyen khoan (QUAY-15); ngan hang la ma NAPAS 6 so. Trong la chua dat. Chi chu doi. */
    public ?string $nhan_tien_ngan_hang = null;

    public ?string $nhan_tien_so_tai_khoan = null;

    public ?string $nhan_tien_chu_tai_khoan = null;

    /** Bieu tuong xac nhan cua co quan quan ly (WEB-02): duong dan duoc cap va anh tren dia public. Thieu mot trong hai thi khong hien. */
    public ?string $xac_nhan_lien_ket = null;

    public ?string $xac_nhan_anh = null;

    /** Thu ngan giam gia vuot muc nay (% tien hang) thi can quan ly duyet. */
    public int $discount_approval_percent;

    /** Giam gia vuot so tien nay cung can duyet, du chua vuot muc %. */
    public int $giam_gia_can_duyet = 500_000;

    /** Phieu nop tien ve cong ty tren muc nay thi phai co nguoi duyet. */
    public int $phieu_nop_can_duyet = 10_000_000;

    /** Phieu chi tien mat tren muc nay thi phai co nguoi duyet (QUAY-17). */
    public int $phieu_chi_can_duyet = 1_000_000;

    /** Phieu nhap hang co tong tien vuot muc nay thi can duyet. */
    public int $purchase_approval_amount;

    /** Khach mua bao nhieu tien thi duoc 1 diem. */
    public int $loyalty_amount_per_point;

    /** 1 diem doi duoc bao nhieu tien khi thanh toan. */
    public int $loyalty_point_value;

    /** Tong chi tieu 12 thang gan nhat de dat hang Bac / Vang / Kim cuong. */
    public int $tier_silver_spend;

    public int $tier_gold_spend;

    public int $tier_diamond_spend;

    /** Du tru nhap hang (KHO-16): so ngay lay so ban binh quan, va so ngay hang can du ban. */
    public int $so_ngay_tinh_binh_quan = 28;

    public int $so_ngay_du_ban = 14;

    /** Cac moc diem gui thu tri an, vi du "1000, 5000". Trong la khong gui. */
    public string $moc_diem_tri_an = '';

    /** Qua nam moi cua trang Recap: cong tac (chi chu doi) va khoang gia goc duoc boc. */
    public bool $qua_nam_moi = false;

    public int $qua_nam_moi_gia_tu = 50_000;

    public int $qua_nam_moi_gia_den = 500_000;

    /** @return list<int> cac moc tang dan, bo so khong hop le */
    public function mocDiem(): array
    {
        $moc = array_values(array_unique(array_filter(array_map('intval', explode(',', $this->moc_diem_tri_an)), fn (int $so): bool => $so > 0)));
        sort($moc);

        return $moc;
    }

    public static function dangNhanDon(): bool
    {
        return app(self::class)->nhan_don_truc_tuyen;
    }

    public static function group(): string
    {
        return 'business';
    }
}
