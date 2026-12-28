<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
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

    public function __construct(private QuyTacDuyet $quyTac, private GhiThanhToan $thanhToan) {}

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
            YeuCauGiamGia::huyCua($nguoi->id, $khoa->don_vi_id);

            return $khoa;
        }, 5);
    }

    /** Tien phai co trong ket: dau ca cong tien mat, thu ho cua ca (khoan hoan la so am) va phieu thu chi da duyet. */
    public function duKien(CaLam $ca): int
    {
        return $ca->tien_dau_ca + (int) DB::table('thanh_toan')
            ->where(['ca_lam_id' => $ca->id, 'trang_thai' => 'da_thanh_toan'])
            ->whereIn('hinh_thuc', GhiThanhToan::TRONG_KET)
            ->sum('so_tien')
            + (int) DB::table('phieu_thu_chi')
                ->where(['ca_lam_id' => $ca->id, 'trang_thai' => 'da_duyet'])
                ->sum(DB::raw("CASE WHEN loai = 'thu' THEN so_tien ELSE -so_tien END"));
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

    /**
     * Tien thu ho da thu nhung chua vao ca nao, cua cua hang dang lam viec (the QUAY-13).
     *
     * @return Collection<int, \stdClass> id, don_hang_id, so_tien, thanh_toan_luc, nguoi_giao
     *
     * @throws AuthorizationException
     */
    public function thuHoChuaVaoCa(User $nguoi): Collection
    {
        return DB::table('thanh_toan')
            ->join('don_hang', 'don_hang.id', '=', 'thanh_toan.don_hang_id')
            ->leftJoin('users', 'users.id', '=', 'thanh_toan.nguoi_thu_id')
            ->where('don_hang.don_vi_id', $this->cuaHangDangLam($nguoi)->id)
            ->where(['thanh_toan.hinh_thuc' => 'thu_ho', 'thanh_toan.trang_thai' => 'da_thanh_toan'])
            ->whereNull('thanh_toan.ca_lam_id')
            ->orderBy('thanh_toan.thanh_toan_luc')->orderBy('thanh_toan.id')
            ->get(['thanh_toan.id', 'thanh_toan.don_hang_id', 'thanh_toan.so_tien', 'thanh_toan.thanh_toan_luc', 'users.name as nguoi_giao']);
    }

    /**
     * Nhan mot khoan thu ho vao ca dang mo cua nguoi bam, chi mot lan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function nhanThuHo(User $nguoi, int $khoan): void
    {
        DB::transaction(function () use ($nguoi, $khoan): void {
            // Khoa ca truoc, nhu ban va tra: dong ca phai cho khoan nay vao xong.
            $ca = $this->caDeBan($nguoi);

            if (! $this->thanhToan->nhanThuHo($khoan, $ca->don_vi_id, $ca->id)) {
                throw ValidationException::withMessages(['thu_ho' => 'Không nhận được khoản này: đã có người nhận vào ca, hoặc không phải tiền thu hộ đã thu của cửa hàng này.']);
            }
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
     * caDeBan va chan ca quen dong: dung truoc moi viec thu tien vao hay chi tien ra khoi ket khi ban, tra hang.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function caHomNay(User $nguoi, string $deLam = 'bán tiếp'): CaLam
    {
        $ca = $this->caDeBan($nguoi);

        if ($ca->quaNgay()) {
            throw ValidationException::withMessages(['ca' => $ca->nhacDongCa($deLam)]);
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
