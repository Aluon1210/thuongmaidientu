<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Modules\BaoCao\Actions\TinhHoaHong;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Doi nguoi ban cua mot don tai quay da hoan thanh, sua nham luc ban (the BC-03). Chi doi duoc o don
 * goc: BaoCaoBanHang::theoNguoiBan coalesce doanh so don tra ve nguoi ban cua don goc nen doi o do la du.
 */
class DoiNguoiBan
{
    public function __construct(private QuyTacDuyet $quyTacDuyet) {}

    /** @throws ValidationException|AuthorizationException */
    public function doi(User $nguoiDoi, int $donHangId, User $nguoiBanMoi): DonHang
    {
        return DB::transaction(function () use ($nguoiDoi, $donHangId, $nguoiBanMoi): DonHang {
            $don = DonHang::query()->lockForUpdate()->findOrFail($donHangId);

            $this->quyTacDuyet->kiem($nguoiDoi, $don->donVi);

            if ($don->kenh !== 'tai_quay' || $don->trang_thai !== 'hoan_thanh' || $don->don_goc_id !== null) {
                throw ValidationException::withMessages(['ma_don' => 'Chỉ đổi được người bán của đơn tại quầy đã hoàn thành, không phải đơn trả.']);
            }

            if ((int) $nguoiBanMoi->id === (int) $don->nguoi_ban_id) {
                throw ValidationException::withMessages(['nguoi_ban_moi_id' => 'Người mới trùng người bán hiện tại.']);
            }

            if ((int) $nguoiBanMoi->id === (int) $nguoiDoi->id) {
                throw ValidationException::withMessages(['nguoi_ban_moi_id' => 'Không tự chuyển doanh số về mình.']);
            }

            if (! $nguoiBanMoi->is_active || ! $nguoiBanMoi->assignments()->where('org_unit_id', $don->don_vi_id)->exists()) {
                throw ValidationException::withMessages(['nguoi_ban_moi_id' => 'Người mới phải đang làm việc và có phân công tại cửa hàng của đơn.']);
            }

            $cu = $don->nguoi_ban_id;
            $don->forceFill(['nguoi_ban_id' => $nguoiBanMoi->id])->save();
            app(TinhHoaHong::class)->doiNguoiBan($don);

            activity()
                ->performedOn($don)
                ->causedBy($nguoiDoi)
                ->event('doi_nguoi_ban')
                ->withProperties(['old' => ['nguoi_ban_id' => $cu], 'attributes' => ['nguoi_ban_id' => $nguoiBanMoi->id]])
                ->log('Đổi người bán đơn '.$don->ma());

            return $don;
        }, 5);
    }
}
