<?php

namespace App\Modules\DonTrucTuyen\Actions;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Notifications\ThuTinhTrangDon;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use App\Modules\ThanhToan\Events\TienDaVe;
use App\Modules\ThanhToan\Models\TienVe;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Noi duy nhat quyet dinh so phan don cho tra tien (the WEB-03): da tra du thi giao cho cua hang,
 * qua han thi het hieu luc. Khoa dong don nen tien ve, lich chay va trang khach goi cung luc van mot ket qua.
 */
class ChotDonChoTraTien
{
    public function __construct(private DoiChieuTienVe $tienVe, private GhiThanhToan $thanhToan, private KhoCuaDon $khoDon) {}

    /** Lop nghe su kien tien ve. Loi chi ghi nhat ky: tien da luu, lich chay se chot lai. */
    public function handle(TienDaVe $suKien): void
    {
        rescue(function () use ($suKien): void {
            $khoan = TienVe::query()->findOrFail($suKien->tienVeId);
            if (! preg_match('/\ADH(\d+)\z/', (string) $khoan->ma_tham_chieu, $khop)) {
                return;
            }
            $don = (int) $khop[1];
            $this->chot($don);

            // Tien ve muon (don het han hoac da huy): van phong phai tra lai khach.
            $trangThai = DonHang::query()->whereKey($don)->where('kenh', 'truc_tuyen')->value('trang_thai');
            if ($khoan->refresh()->don_hang_id === null && in_array($trangThai, ['het_han', 'da_huy'], true)) {
                $this->baoVanPhong('Tiền về muộn cho đơn '.TienIch::ma($don), TienIch::tien($khoan->so_tien).' · xem ở Tiền về chưa khớp');
            }
        });
    }

    public function chot(int $donHangId): void
    {
        $moi = DB::transaction(function () use ($donHangId): ?string {
            $don = DonHang::query()->lockForUpdate()->find($donHangId);
            if ($don?->trang_thai !== 'cho_tra_tien') {
                return null;
            }

            $han = $don->hanTra();
            $khoan = $this->tienVe->ganDon($don->ma(), $don->tong_tien, $don->id, $han);
            if (is_array($khoan)) {
                foreach ($khoan as $k) {
                    $this->thanhToan->chuyenKhoanWeb($don->id, $k->so_tien, $k->ma_giao_dich);
                }
                $don->forceFill(['trang_thai' => 'cho_xac_nhan'])->save();
            } elseif (now()->startOfSecond()->greaterThan($han)) {
                $don->forceFill(['trang_thai' => 'het_han'])->save();
            } else {
                return null;
            }

            activity()->performedOn($don)->event($don->trang_thai)
                ->withProperties(['old' => ['trang_thai' => 'cho_tra_tien'], 'attributes' => ['trang_thai' => $don->trang_thai]])
                ->log($don->trang_thai === 'het_han' ? 'Hết hạn trả tiền' : 'Đã nhận tiền chuyển khoản');

            return $don->trang_thai;
        }, 5);

        if ($moi !== 'cho_xac_nhan') {
            return;
        }

        DanhMucWeb::xoaDem();

        // Don da luu: loi thong bao chi ghi nhat ky.
        rescue(function () use ($donHangId): void {
            $don = DonHang::query()->findOrFail($donHangId);
            XuLyDonHang::baoCuaHang($don, 'Đơn mới (đã trả trước)');

            $ton = DB::table('ton_kho')->where('don_vi_id', $don->don_vi_id)->pluck('so_luong', 'bien_the_id');
            $can = $this->khoDon->soLuongCanDung($don);
            // So dang giu gom ca don nay: ton it hon la khong du cho moi don dang cho.
            $giu = GiuHang::theo([$don->don_vi_id], $can->keys())[$don->don_vi_id] ?? [];
            if ($can->keys()->contains(fn (int $bienThe): bool => (int) ($ton[$bienThe] ?? 0) < ($giu[$bienThe] ?? 0))) {
                $this->baoVanPhong('Đơn '.$don->ma().' đã trả tiền nhưng hết hàng', $don->donVi->name.' · chuyển cửa hàng khác hoặc hủy để hoàn tiền');
            }
        });
        ThuTinhTrangDon::gui($donHangId, 'cho_xac_nhan');
    }

    /** @return int so don vua het han hoac vua chot duoc; chay theo lich o routes/console.php */
    public function quetQuaHan(): int
    {
        $ids = DonHang::query()->where('kenh', 'truc_tuyen')->where('trang_thai', 'cho_tra_tien')
            ->where('created_at', '<', now()->subMinutes(DonHang::PHUT_CHO_TRA))->pluck('id');
        foreach ($ids as $id) {
            rescue(fn () => $this->chot((int) $id));
        }

        return $ids->count();
    }

    /** Nguoi doi chieu tien o don vi goc; khong co ai thi bao chu. */
    private function baoVanPhong(string $tieuDe, string $noiDung): void
    {
        $co = fn (\Closure $phanCong) => User::query()->where('is_active', true)->whereHas('assignments', $phanCong)->get();

        $nguoi = $co(fn (Builder $q) => $q->whereHas('orgUnit', fn (Builder $o) => $o->whereNull('parent_id'))
            ->whereHas('role.permissions', fn (Builder $p) => $p->where('name', DoiChieuTienVe::QUYEN)));
        if ($nguoi->isEmpty()) {
            $nguoi = $co(fn (Builder $q) => $q->whereHas('role', fn (Builder $r) => $r->where('name', Role::OWNER)));
        }

        NotificationFacade::sendNow($nguoi, Notification::make()->title($tieuDe)->body($noiDung)->warning()->toDatabase());
    }
}
