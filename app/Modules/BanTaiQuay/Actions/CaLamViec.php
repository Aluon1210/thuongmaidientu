<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Models\OrgUnit;
use App\Models\User;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\Nen\Enums\OrgUnitType;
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
    /** shortcut: dung quyen xu ly don; QUAY-04 doi sang quyen ban tai quay. */
    public const QUYEN = XuLyDonHang::QUYEN;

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
     * Dong ca cua chinh minh; lam o cua hang khac van dong duoc.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function dong(User $nguoi, int $ca): CaLam
    {
        return DB::transaction(function () use ($nguoi, $ca): CaLam {
            $khoa = CaLam::query()->lockForUpdate()->find($ca);

            if ($khoa?->thu_ngan_id !== $nguoi->id) {
                throw new AuthorizationException('Bạn chỉ đóng được ca của mình.');
            }
            if ($khoa->dong_luc !== null) {
                throw ValidationException::withMessages(['ca' => 'Ca này đã đóng.']);
            }

            $khoa->forceFill(['dong_luc' => now()])->save();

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
