<?php

namespace App\Modules\ThanhToan\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Noi duy nhat ghi va doi trang thai bang thanh_toan. Khong kiem quyen, khong mo giao dich: noi goi lam ca hai.
 */
class GhiThanhToan
{
    /** Hinh thuc thu ngan chon o quay; chuyen khoan, the, vi do thu ngan tu xac nhan. */
    public const TAI_QUAY = ['tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản', 'the_ngan_hang' => 'Thẻ', 'vi_dien_tu' => 'Ví điện tử'];

    /** Hinh thuc lam doi tien trong ket cua ca. */
    public const TRONG_KET = ['tien_mat', 'thu_ho'];

    /** Khoan thu ho cho giao hang cua don truc tuyen. */
    public function choThuHo(int $don, int $soTien): void
    {
        DB::table('thanh_toan')->insert([
            'don_hang_id' => $don,
            'hinh_thuc' => 'thu_ho',
            'trang_thai' => 'cho_thanh_toan',
            'so_tien' => $soTien,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Khoan thu tai quay, gan vao ca; so am la hoan. So tien la phan tra cho don, khong phai tien khach dua. */
    public function taiQuay(int $don, string $hinhThuc, int $soTien, int $caLam, int $nguoiThu, ?string $maGiaoDich = null): void
    {
        DB::table('thanh_toan')->insert([
            'don_hang_id' => $don,
            'ca_lam_id' => $caLam,
            'hinh_thuc' => $hinhThuc,
            'trang_thai' => 'da_thanh_toan',
            'so_tien' => $soTien,
            'ma_giao_dich' => $maGiaoDich,
            'nguoi_thu_id' => $nguoiThu,
            'thanh_toan_luc' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function daThuHo(int $don, ?int $nguoiThu, ?int $caLam): void
    {
        DB::table('thanh_toan')
            ->where(['don_hang_id' => $don, 'hinh_thuc' => 'thu_ho', 'trang_thai' => 'cho_thanh_toan'])
            ->update(['trang_thai' => 'da_thanh_toan', 'nguoi_thu_id' => $nguoiThu, 'thanh_toan_luc' => now(), 'ca_lam_id' => $caLam, 'updated_at' => now()]);
    }

    /**
     * Dua khoan thu ho da thu ma chua co ca vao ca (the QUAY-13). Giu nguyen nguoi thu, luc thu.
     * Dieu kien nam trong cau cap nhat: hai nguoi cung bam thi chi mot nguoi doi duoc dong.
     */
    public function nhanThuHo(int $khoan, int $donVi, int $caLam): bool
    {
        return DB::table('thanh_toan')
            ->where(['id' => $khoan, 'hinh_thuc' => 'thu_ho', 'trang_thai' => 'da_thanh_toan'])
            ->whereNull('ca_lam_id')
            ->whereIn('don_hang_id', fn ($q) => $q->select('id')->from('don_hang')->where('don_vi_id', $donVi))
            ->update(['ca_lam_id' => $caLam, 'updated_at' => now()]) === 1;
    }

    /** Don bi huy hoac giao khong thanh: khoan con cho thu khong thu nua. */
    public function boChoThu(int $don): void
    {
        DB::table('thanh_toan')
            ->where(['don_hang_id' => $don, 'trang_thai' => 'cho_thanh_toan'])
            ->update(['trang_thai' => 'that_bai', 'updated_at' => now()]);
    }
}
