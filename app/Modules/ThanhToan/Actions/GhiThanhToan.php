<?php

namespace App\Modules\ThanhToan\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Noi duy nhat ghi va doi trang thai bang thanh_toan. Khong kiem quyen, khong mo giao dich: noi goi lam ca hai.
 */
class GhiThanhToan
{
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

    /** Tien mat thu tai quay, gan vao ca. So tien la tong don, khong phai tien khach dua. */
    public function tienMat(int $don, int $soTien, int $caLam, int $nguoiThu): void
    {
        DB::table('thanh_toan')->insert([
            'don_hang_id' => $don,
            'ca_lam_id' => $caLam,
            'hinh_thuc' => 'tien_mat',
            'trang_thai' => 'da_thanh_toan',
            'so_tien' => $soTien,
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

    /** Don bi huy hoac giao khong thanh: khoan con cho thu khong thu nua. */
    public function boChoThu(int $don): void
    {
        DB::table('thanh_toan')
            ->where(['don_hang_id' => $don, 'trang_thai' => 'cho_thanh_toan'])
            ->update(['trang_thai' => 'that_bai', 'updated_at' => now()]);
    }
}
