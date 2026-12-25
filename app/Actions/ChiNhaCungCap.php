<?php

namespace App\Actions;

use App\Models\NhaCungCap;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Cho duy nhat ghi phieu chi nha cung cap. Khong cho chi qua so con no.
 */
class ChiNhaCungCap
{
    private const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * @param  array<string, mixed>  $duLieu  nha_cung_cap_id, so_tien, hinh_thuc, ngay_chi (Y-m-d, gio Viet Nam), ghi_chu
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function ghi(User $nguoi, array $duLieu): PhieuChiNhaCungCap
    {
        if (! $nguoi->can('create', PhieuChiNhaCungCap::class)) {
            throw new AuthorizationException('Bạn không có quyền ghi phiếu chi.');
        }

        $duLieu = Validator::make($duLieu, [
            'nha_cung_cap_id' => ['required', 'integer', Rule::exists('nha_cung_cap', 'id')],
            'so_tien' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'hinh_thuc' => ['required', Rule::in(array_keys(PhieuChiNhaCungCap::HINH_THUC))],
            'ngay_chi' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now(self::GIO)->toDateString()],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
        ], [
            'ngay_chi.before_or_equal' => 'Ngày chi không được ở tương lai.',
        ], [
            'nha_cung_cap_id' => 'nhà cung cấp', 'so_tien' => 'số tiền', 'hinh_thuc' => 'hình thức', 'ngay_chi' => 'ngày chi', 'ghi_chu' => 'ghi chú',
        ])->validate();

        // Chan bam hai lan: giu khoa sau khi ghi xong, nhu DatHang.
        $khoa = Cache::lock('chi-ncc:'.$nguoi->id.':'.(int) $duLieu['nha_cung_cap_id'].':'.(int) $duLieu['so_tien'], 10);
        if (! $khoa->get()) {
            throw ValidationException::withMessages(['so_tien' => 'Phiếu chi này vừa được gửi. Xem lịch sử chi trước khi ghi lại.']);
        }

        try {
            return DB::transaction(fn (): PhieuChiNhaCungCap => $this->luu($nguoi, $duLieu), 5);
        } catch (Throwable $e) {
            $khoa->release();

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $duLieu  da qua kiem tra
     */
    private function luu(User $nguoi, array $duLieu): PhieuChiNhaCungCap
    {
        // Khoa dong nha cung cap de cac lan chi xep hang; doc hai tong co khoa de luon thay ban moi nhat.
        $ncc = NhaCungCap::query()->whereKey($duLieu['nha_cung_cap_id'])->lockForUpdate()->firstOrFail();
        $no = (int) $ncc->phieuNhap()->where('trang_thai', 'hoan_thanh')->lockForUpdate()->sum('tong_tien')
            - (int) $ncc->phieuChi()->lockForUpdate()->sum('so_tien');

        if ((int) $duLieu['so_tien'] > $no) {
            throw ValidationException::withMessages(['so_tien' => 'Chi quá số còn nợ ('.TienIch::tien(max($no, 0)).').']);
        }

        $phieu = new PhieuChiNhaCungCap;
        $phieu->forceFill([
            'nha_cung_cap_id' => $ncc->id,
            'don_vi_id' => OrgUnit::query()->whereNull('parent_id')->firstOrFail()->id,
            'so_tien' => (int) $duLieu['so_tien'],
            'hinh_thuc' => $duLieu['hinh_thuc'],
            'chi_luc' => Carbon::parse($duLieu['ngay_chi'], self::GIO)->utc(),
            'ghi_chu' => $duLieu['ghi_chu'] ?? null,
            'nguoi_tao_id' => $nguoi->id,
        ])->save();

        return $phieu;
    }
}
