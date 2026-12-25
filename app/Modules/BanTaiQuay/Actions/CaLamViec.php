<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Ca lam tai quay (the QUAY-01): mo, dong va cho kiem "da mo ca chua" truoc khi ban.
 * Moi nguoi mot ca dang mo; bang khong co rang buoc nen khoa dong nguoi dung khi mo.
 */
class CaLamViec
{
    public const QUYEN = 'BanTaiQuay:DonHang';

    public function __construct(private QuyTacDuyet $quyTac) {}

    /**
     * Mo ca tai cua hang dang lam viec. Khong goi trong giao dich da doc du lieu.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function mo(User $nguoi, mixed $tienDauCa): CaLam
    {
        $cuaHang = $this->cuaHangDangLam($nguoi);
        $tien = filter_var($tienDauCa, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000_000]]);

        if ($tien === false) {
            throw ValidationException::withMessages(['tien_dau_ca' => 'Tiền đầu ca là số nguyên từ 0 đến 1.000.000.000 đồng.']);
        }

        return DB::transaction(function () use ($nguoi, $cuaHang, $tien): CaLam {
            // Khoa truoc moi lan doc: hai may cung mo thi may sau cho, roi thay ca cua may truoc.
            DB::table('users')->where('id', $nguoi->id)->lockForUpdate()->first();

            if ($dangMo = $this->dangMo($nguoi)) {
                $luc = $dangMo->mo_luc->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m');

                throw ValidationException::withMessages(['ca' => "Bạn đang có ca mở ở {$dangMo->donVi->name} từ {$luc}. Đóng ca đó trước."]);
            }

            return CaLam::query()->create(['don_vi_id' => $cuaHang->id, 'thu_ngan_id' => $nguoi->id, 'tien_dau_ca' => $tien, 'mo_luc' => now()]);
        }, 5);
    }

    /**
     * Dong ca cua chinh minh voi so tien dem duoc (the QUAY-12); lam o cua hang khac van dong duoc.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function dong(User $nguoi, int $ca, mixed $demDuoc, ?string $ghiChu = null): CaLam
    {
        $dem = filter_var($demDuoc, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000_000_000]]);
        if ($dem === false) {
            throw ValidationException::withMessages(['tien_mat_dem_duoc' => 'Đếm tiền trong két rồi nhập số nguyên từ 0.']);
        }
        $ghiChu = trim((string) $ghiChu);
        if (mb_strlen($ghiChu) > 255) {
            throw ValidationException::withMessages(['ghi_chu' => 'Ghi chú tối đa 255 ký tự.']);
        }

        return DB::transaction(function () use ($nguoi, $ca, $dem, $ghiChu): CaLam {
            $khoa = CaLam::query()->lockForUpdate()->find($ca);

            if ($khoa?->thu_ngan_id !== $nguoi->id) {
                throw new AuthorizationException('Bạn chỉ đóng được ca của mình.');
            }
            if ($khoa->dong_luc !== null) {
                throw ValidationException::withMessages(['ca' => 'Ca này đã đóng.']);
            }

            // Ban, huy, tra, nhan thu ho deu khoa dong ca truoc: tinh sau khoa thi khong khoan nao lot.
            $khoa->forceFill([
                'dong_luc' => now(),
                'tien_mat_du_kien' => $this->duKien($khoa),
                'tien_mat_dem_duoc' => $dem,
                'ghi_chu' => $ghiChu === '' ? null : $ghiChu,
            ])->save();

            return $khoa;
        }, 5);
    }

    /** Tien phai co trong ket: dau ca cong moi khoan tien mat, thu ho cua ca (khoan hoan la so am). */
    public function duKien(CaLam $ca): int
    {
        return $ca->tien_dau_ca + (int) DB::table('thanh_toan')
            ->where(['ca_lam_id' => $ca->id, 'trang_thai' => 'da_thanh_toan'])
            ->whereIn('hinh_thuc', GhiThanhToan::TRONG_KET)
            ->sum('so_tien');
    }

    /**
     * Quan ly xac nhan ca da dong, theo QuyTacDuyet.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function xacNhan(User $quanLy, int $ca): CaLam
    {
        // Kiem quyen truoc giao dich (nhu QuyTacDuyet::duyetPhieu); don vi va thu ngan cua ca khong doi.
        $can = CaLam::query()->find($ca);
        if ($can === null || ! $this->quyTac->duocDuyet($quanLy, $can->donVi, $can->thu_ngan_id)) {
            throw new AuthorizationException('Bạn không được xác nhận ca này.');
        }

        return DB::transaction(function () use ($quanLy, $ca): CaLam {
            $khoa = CaLam::query()->lockForUpdate()->findOrFail($ca);

            if ($khoa->dong_luc === null) {
                throw ValidationException::withMessages(['ca' => 'Ca chưa đóng.']);
            }
            if ($khoa->xac_nhan_luc !== null) {
                throw ValidationException::withMessages(['ca' => 'Ca này đã được xác nhận.']);
            }

            $khoa->forceFill(['nguoi_xac_nhan_id' => $quanLy->id, 'xac_nhan_luc' => now()])->save();

            return $khoa;
        }, 5);
    }

    public function dangMo(User $nguoi): ?CaLam
    {
        return CaLam::query()->where('thu_ngan_id', $nguoi->id)->whereNull('dong_luc')->first();
    }

    /**
     * Ca dung de ghi don ban tai quay. Goi dau tien trong giao dich ban: khoa dong ca de dong ca phai cho don ghi xong.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function caDeBan(User $nguoi): CaLam
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('CaLamViec::caDeBan phai nam trong giao dich ban hang.');
        }

        $ca = CaLam::query()->where('thu_ngan_id', $nguoi->id)->whereNull('dong_luc')->lockForUpdate()->first();
        $cuaHang = $this->cuaHangDangLam($nguoi);

        if ($ca === null) {
            throw ValidationException::withMessages(['ca' => 'Chưa mở ca. Mở ca trước khi bán hàng.']);
        }
        if ($ca->don_vi_id !== $cuaHang->id) {
            throw ValidationException::withMessages(['ca' => "Ca đang mở ở {$ca->donVi->name}. Đóng ca đó rồi mở ca ở đây."]);
        }

        return $ca;
    }

    /**
     * Don vi dang lam viec phai la cua hang dang hoat dong, va vai tro o do duoc ban.
     *
     * @throws AuthorizationException
     */
    public function cuaHangDangLam(User $nguoi): OrgUnit
    {
        $donVi = $nguoi->activeUnit();

        if ($donVi?->type !== OrgUnitType::Store || ! $donVi->is_active || ! $nguoi->can(self::QUYEN)) {
            throw new AuthorizationException('Bạn không được bán hàng ở đây. Chuyển sang cửa hàng bạn được phân công.');
        }

        return $donVi;
    }
}
