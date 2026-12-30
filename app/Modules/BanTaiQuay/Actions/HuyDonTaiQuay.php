<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Actions\GhiKho;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\BanTaiQuay\Support\ChuongQuay;
use App\Modules\DonTrucTuyen\Actions\KhoCuaDon;
use App\Modules\DonTrucTuyen\Events\DonDaHuy;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Huy ca don tai quay khi ca cua don con mo (the QUAY-08). Ca da dong thi dung tra hang.
 */
class HuyDonTaiQuay
{
    public function __construct(
        private CaLamViec $ca,
        private GhiKho $kho,
        private KhoCuaDon $khoDon,
        private GhiThanhToan $thanhToan,
    ) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function huy(User $thuNgan, int $don, string $lyDo): void
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 255) {
            $this->tuChoi('ly_do', 'Ghi lý do hủy, tối đa 255 ký tự.');
        }

        // Ca cua don tai quay khong doi sau khi ban, nen doc truoc giao dich de khoa ca truoc.
        $caCuaDon = DB::table('thanh_toan')->where('don_hang_id', $don)->whereNotNull('ca_lam_id')->value('ca_lam_id');

        $don = DB::transaction(function () use ($thuNgan, $don, $lyDo, $caCuaDon): DonHang {
            // Cung chieu khoa voi BanTaiQuay::hoanThanh: ca roi moi den ton.
            $ca = CaLam::query()->whereKey($caCuaDon)->lockForUpdate()->first();
            $cuaHang = $this->ca->cuaHangDangLam($thuNgan);

            $don = DonHang::query()->lockForUpdate()->find($don);
            if ($don === null || $don->kenh !== 'tai_quay' || $don->don_vi_id !== $cuaHang->id) {
                $this->tuChoi('don', 'Không tìm thấy đơn tại quầy của cửa hàng này.');
            }
            if ($don->trang_thai !== 'hoan_thanh') {
                $this->tuChoi('don', $don->trang_thai === 'da_huy' ? 'Đơn này đã hủy.' : 'Đơn này không hủy được.');
            }
            if ($don->getAttribute('don_goc_id') !== null) {
                $this->tuChoi('don', 'Đơn trả hàng không hủy được.');
            }
            // Huy them don da tra thi ton, tien va diem bi hoan hai lan.
            if (DonHang::query()->where('don_goc_id', $don->id)->lockForUpdate()->value('id') !== null) {
                $this->tuChoi('don', 'Đơn này đã có trả hàng, không hủy được.');
            }
            if ($ca === null || $ca->dong_luc !== null) {
                $this->tuChoi('don', 'Ca của đơn này đã đóng, không hủy được. Hãy dùng Trả hàng.');
            }
            if ($ca->thu_ngan_id !== $thuNgan->id) {
                $this->tuChoi('don', 'Đơn này bán trong ca của người khác. Người mở ca đó mới hủy được.');
            }

            if ($ca->quaNgay()) {
                $this->tuChoi('don', 'Ca của đơn này mở từ ngày '.$ca->mo_luc->timezone('Asia/Ho_Chi_Minh')->format('d/m').' chưa đóng nên không hủy được. Đóng ca cũ, mở ca mới rồi dùng Trả hàng.');
            }

            $bienThe = $don->chiTiet()->lockForUpdate()->pluck('bien_the_id');
            $this->kho->khoa($don->don_vi_id, $bienThe);
            $this->khoDon->nhapLai($don, $thuNgan);
            $don->chiTiet()->update(['bao_hanh_den' => null]);

            // Moi khoan da thu mot dong am cung hinh thuc, de tien ket chi tru phan tien mat.
            foreach (DB::table('thanh_toan')->where(['don_hang_id' => $don->id, 'trang_thai' => 'da_thanh_toan'])->orderBy('id')->get(['hinh_thuc', 'so_tien']) as $k) {
                $this->thanhToan->taiQuay($don->id, $k->hinh_thuc, -(int) $k->so_tien, $ca->id, $thuNgan->id);
            }

            $don->forceFill(['trang_thai' => 'da_huy', 'ly_do_huy' => $lyDo, 'huy_luc' => now(), 'nguoi_huy_id' => $thuNgan->id])->save();
            DonDaHuy::dispatch($don->id);

            return $don;
        }, 5);

        ChuongQuay::bao($don, 'Hủy đơn tại quầy', 'hoàn '.TienIch::tien($don->tong_tien, OrgUnit::tienTeCua($don->don_vi_id)).' · '.$lyDo, $thuNgan->id);
    }

    private function tuChoi(string $o, string $thongBao): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
