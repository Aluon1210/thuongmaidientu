<?php

namespace App\Modules\ThanhToan\Actions;

use App\Modules\Nen\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    /** Tien khach tra truoc cho don tren web (the WEB-03): khong thuoc ca nao. */
    public function chuyenKhoanWeb(int $don, int $soTien, string $maGiaoDich): void
    {
        DB::table('thanh_toan')->insert([
            'don_hang_id' => $don,
            'hinh_thuc' => 'chuyen_khoan',
            'trang_thai' => 'da_thanh_toan',
            'so_tien' => $soTien,
            'ma_giao_dich' => $maGiaoDich,
            'thanh_toan_luc' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Khoan tra lai khach cho duyet: chuyen khoan (chuyen tay, QD-21) hoac tien mat. $soTien duong. */
    public function choHoan(int $don, int $soTien, ?int $caLam = null, string $hinhThuc = 'chuyen_khoan'): void
    {
        DB::table('thanh_toan')->insert([
            'don_hang_id' => $don,
            'ca_lam_id' => $caLam,
            'hinh_thuc' => $hinhThuc,
            'trang_thai' => 'cho_thanh_toan',
            'so_tien' => -$soTien,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Don web da tra truoc bi huy: ghi mot khoan am cho duyet. Noi goi da khoa don va chi goi mot lan. */
    public function canHoan(int $don): void
    {
        $daTra = (int) DB::table('thanh_toan')->where(['don_hang_id' => $don, 'hinh_thuc' => 'chuyen_khoan', 'trang_thai' => 'da_thanh_toan'])->sum('so_tien');
        if ($daTra > 0) {
            $this->choHoan($don, $daTra);
        }
    }

    /**
     * Nguoi duyet xac nhan da chuyen tra. Dieu kien nam trong cau cap nhat: bam hai lan chi mot lan doi.
     *
     * @throws ValidationException
     */
    public function daHoan(int $khoan, User $nguoi, string $maGiaoDich): bool
    {
        $maGiaoDich = mb_strtoupper(trim($maGiaoDich));
        if ($maGiaoDich === '' || mb_strlen($maGiaoDich) > 100) {
            throw ValidationException::withMessages(['ma_giao_dich' => 'Nhập mã giao dịch hoàn tiền, tối đa 100 ký tự.']);
        }

        try {
            return DB::table('thanh_toan')
                ->where(['id' => $khoan, 'hinh_thuc' => 'chuyen_khoan', 'trang_thai' => 'cho_thanh_toan'])
                ->where('so_tien', '<', 0)
                ->update(['trang_thai' => 'da_thanh_toan', 'ma_giao_dich' => $maGiaoDich, 'nguoi_thu_id' => $nguoi->id, 'thanh_toan_luc' => now(), 'updated_at' => now()]) === 1;
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['ma_giao_dich' => 'Mã giao dịch này đã dùng.']);
        }
    }

    /** Cac buoc cua khoan hoan tien mat. Dieu kien nam trong cau cap nhat: bam hai lan chi mot lan doi. */
    public function duyetHoanMat(int $khoan, int $nguoi): bool
    {
        return $this->khoanHoanMat($khoan, ['cho_thanh_toan'])
            ->update(['trang_thai' => 'da_duyet', 'nguoi_duyet_id' => $nguoi, 'duyet_luc' => now(), 'updated_at' => now()]) === 1;
    }

    public function huyHoanMat(int $khoan, int $nguoi): bool
    {
        return $this->khoanHoanMat($khoan, ['cho_thanh_toan', 'da_duyet'])
            ->update(['trang_thai' => 'that_bai', 'nguoi_duyet_id' => $nguoi, 'duyet_luc' => now(), 'updated_at' => now()]) === 1;
    }

    /** Doi sang chuyen khoan: thanh khoan cho o "Can hoan tien", nguoi bam "Da hoan" la nguoi duyet. */
    public function hoanMatSangChuyenKhoan(int $khoan): bool
    {
        return $this->khoanHoanMat($khoan, ['cho_thanh_toan', 'da_duyet'])
            ->update(['hinh_thuc' => 'chuyen_khoan', 'trang_thai' => 'cho_thanh_toan', 'nguoi_duyet_id' => null, 'duyet_luc' => null, 'updated_at' => now()]) === 1;
    }

    /** Dua tien: chi khoan da duyet cua cua hang nay, ghi vao ca cua nguoi dua. */
    public function chiHoanMat(int $khoan, int $donVi, int $caLam, int $nguoi): bool
    {
        return $this->khoanHoanMat($khoan, ['da_duyet'])
            ->whereIn('don_hang_id', fn ($q) => $q->select('id')->from('don_hang')->where('don_vi_id', $donVi))
            ->update(['trang_thai' => 'da_thanh_toan', 'ca_lam_id' => $caLam, 'nguoi_thu_id' => $nguoi, 'thanh_toan_luc' => now(), 'updated_at' => now()]) === 1;
    }

    /** @param  list<string>  $trangThai */
    private function khoanHoanMat(int $khoan, array $trangThai): Builder
    {
        return DB::table('thanh_toan')->where(['id' => $khoan, 'hinh_thuc' => 'tien_mat'])
            ->whereIn('trang_thai', $trangThai)->where('so_tien', '<', 0);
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
