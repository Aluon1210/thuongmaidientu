<?php

namespace App\Modules\KhachHang\Actions;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Settings\BusinessSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Doi diem thanh tien tru vao don tai quay (the KH-03).
 */
class DoiDiem
{
    public function __construct(private BusinessSettings $caiDat) {}

    /**
     * So diem nhieu nhat dung duoc cho so tien phai tra. Chi tinh diem doi duoc tron gia tri: phan le cua so tien khach tra
     * bang tien, khong mat ca mot diem cho phan le do.
     */
    public function toiDa(int $phaiTra, int $diemCo): int
    {
        $giaTri = $this->caiDat->loyalty_point_value;

        return $giaTri <= 0 ? 0 : max(0, min($diemCo, intdiv($phaiTra, $giaTri)));
    }

    /**
     * Goi trong giao dich ban, sau khi da ghi dong don (tien_hang, tien_giam_gia) va truoc khi phat DonHoanThanh.
     * Giao dich phai cho thu lai: MariaDB bao loi 1020 hoac khoa cheo cho nguoi den sau, chay lai moi thay so diem moi.
     *
     * @return int so tien tru vao don
     *
     * @throws ValidationException
     */
    public function tru(int $khach, int $soDiem, int $don): int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('DoiDiem::tru phai nam trong giao dich cua noi goi.');
        }
        if ($soDiem <= 0) {
            $this->tuChoi('Số điểm muốn dùng phải lớn hơn 0.');
        }
        $giaTri = $this->caiDat->loyalty_point_value;
        if ($giaTri <= 0) {
            $this->tuChoi('Cửa hàng đang tắt đổi điểm.');
        }
        if (DB::table('khach_hang')->where('id', $khach)->lockForUpdate()->value('id') === null) {
            $this->tuChoi('Khách này không còn trong hệ thống.');
        }

        $donHang = DB::table('don_hang')->where(['id' => $don, 'khach_hang_id' => $khach, 'kenh' => 'tai_quay'])->first(['tien_hang', 'tien_giam_gia', 'nguoi_tao_id', 'don_vi_id']);
        if ($donHang === null) {
            $this->tuChoi('Điểm chỉ dùng được cho đơn tại quầy của chính khách này.');
        }

        if (! OrgUnit::query()->whereKey($donHang->don_vi_id)->firstOrFail()->batMoDun('diem_thanh_vien')) {
            $this->tuChoi('Điểm thành viên không dùng ở nước này.');
        }

        // Phai doc co khoa: giao dich ban da doc du lieu tu truoc nen cau doc thuong con thay so diem cu.
        $so = DB::table('lich_su_diem')->where('khach_hang_id', $khach)->lockForUpdate()->get(['don_hang_id', 'so_diem', 'ly_do']);
        if ($so->contains(fn (\stdClass $d): bool => (int) $d->don_hang_id === $don && $d->ly_do === 'doi_diem')) {
            $this->tuChoi('Đơn này đã đổi điểm rồi.');
        }
        $co = (int) $so->sum('so_diem');
        if ($soDiem > $co) {
            $this->tuChoi($co < 0 ? 'Khách đang âm '.number_format(-$co, 0, ',', '.').' điểm nên chưa đổi được.' : 'Khách chỉ còn '.number_format($co, 0, ',', '.').' điểm.');
        }
        $toiDa = $this->toiDa((int) $donHang->tien_hang - (int) $donHang->tien_giam_gia, $co);
        if ($soDiem > $toiDa) {
            $this->tuChoi('Đơn này chỉ dùng được tối đa '.number_format($toiDa, 0, ',', '.').' điểm.');
        }

        DB::table('lich_su_diem')->insert([
            'khach_hang_id' => $khach,
            'don_hang_id' => $don,
            'so_diem' => -$soDiem,
            'ly_do' => 'doi_diem',
            // Don tai quay do thu ngan lap.
            'nguoi_tao_id' => $donHang->nguoi_tao_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $soDiem * $giaTri;
    }

    private function tuChoi(string $thongBao): never
    {
        throw ValidationException::withMessages(['so_diem' => $thongBao]);
    }
}
