<?php

namespace App\Modules\BaoHanh\Actions;

use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use App\Modules\BaoHanh\Policies\PhieuBaoHanhPolicy;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\TraCuuHoaDon;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class XuLyBaoHanh
{
    public function __construct(private PhieuBaoHanhPolicy $policy) {}

    /** @return array<int, string> */
    public function timMay(User $nguoi, string $tuKhoa): array
    {
        $this->choPhep($this->policy->create($nguoi));
        $ma = array_column(TraCuuHoaDon::tim($nguoi, $tuKhoa)['don'], 'ma');
        $ids = array_map(fn (string $m): int => (int) substr($m, 2), $ma);

        return ChiTietDonHang::query()->whereIn('don_hang_id', $ids)->where('so_luong', 1)
            ->whereDate('bao_hanh_den', '>=', now('Asia/Ho_Chi_Minh')->toDateString())
            ->whereNotIn('id', DB::table('chi_tiet_don_hang')->whereNotNull('dong_goc_id')->select('dong_goc_id'))
            ->whereNotIn('id', PhieuBaoHanh::query()->where('trang_thai', '!=', 'da_tra')->select('chi_tiet_don_hang_id'))
            ->whereIn('don_hang_id', DonHang::query()->whereNotNull('khach_hang_id')->select('id'))
            ->get(['id', 'ten_hang', 'so_seri', 'don_hang_id'])->mapWithKeys(fn (ChiTietDonHang $d): array => [
                $d->id => $d->ten_hang.' · '.($d->so_seri ?? 'Chưa có sê-ri').' · DH'.str_pad((string) $d->don_hang_id, 6, '0', STR_PAD_LEFT),
            ])->all();
    }

    /** @param array<string, mixed> $duLieu */
    public function tiepNhan(User $nguoi, array $duLieu): PhieuBaoHanh
    {
        $this->choPhep($this->policy->create($nguoi));
        // Nuoc theo cua hang tiep nhan; chua chon thi theo don vi dang lam.
        $cuaHangChon = OrgUnit::query()->find((int) ($duLieu['don_vi_id'] ?? 0));
        $maNuoc = $cuaHangChon === null ? SoDienThoai::maNuocDangLam() : SoDienThoai::maNuocCua($cuaHangChon);
        $d = Validator::make($duLieu, [
            'tu_khoa' => ['required', 'string', 'max:100'], 'don_vi_id' => ['required', 'integer'],
            'chi_tiet_don_hang_id' => ['required', 'integer'], 'ten_nguoi_giao' => ['required', 'string', 'max:255'],
            'so_dien_thoai_lien_he' => ['required', 'string', SoDienThoai::luat($maNuoc)],
            'so_seri' => ['nullable', 'string', 'max:255'], 'mo_ta_loi' => ['required', 'string', 'max:5000'],
            'tinh_trang_tiep_nhan' => ['required', 'string', 'max:5000'], 'phu_kien_kem_theo' => ['nullable', 'string', 'max:5000'],
            'ngay_hen_tra' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString()],
            'ghi_chu_noi_bo' => ['nullable', 'string', 'max:5000'],
        ])->validate();
        $d['so_dien_thoai_lien_he'] = SoDienThoai::chuanHoa($d['so_dien_thoai_lien_he'], $maNuoc);

        return DB::transaction(function () use ($nguoi, $d): PhieuBaoHanh {
            $cuaHang = OrgUnit::query()->find((int) $d['don_vi_id']);
            $this->choPhep($cuaHang !== null && $cuaHang->is_active && $cuaHang->type === OrgUnitType::Store && $nguoi->canAccessUnit($cuaHang));
            $dong = ChiTietDonHang::query()->find((int) $d['chi_tiet_don_hang_id']);
            $this->kiemTra($dong !== null, 'chi_tiet_don_hang_id', 'Không tìm thấy máy phù hợp.');
            // Cung khoa don goc truoc dong hang voi TraHang; doc lai sau khi da khoa.
            $don = DonHang::query()->lockForUpdate()->findOrFail($dong->don_hang_id);
            $dong = ChiTietDonHang::query()->lockForUpdate()->findOrFail($dong->id);
            $ma = array_column(TraCuuHoaDon::tim($nguoi, $d['tu_khoa'])['don'], 'ma');
            $this->kiemTra(in_array($don->ma(), $ma, true), 'tu_khoa', 'Máy không thuộc chứng từ vừa tra cứu.');
            $this->kiemTra($don->trang_thai === 'hoan_thanh' && $don->don_goc_id === null && $don->khach_hang_id !== null && $dong->so_luong === 1,
                'chi_tiet_don_hang_id', 'Chỉ nhận từng máy thuộc đơn bán đã hoàn thành và có hồ sơ khách.');
            $this->kiemTra($dong->bao_hanh_den !== null && $dong->bao_hanh_den->toDateString() >= now('Asia/Ho_Chi_Minh')->toDateString(),
                'chi_tiet_don_hang_id', 'Máy không có bảo hành hoặc đã hết hạn.');
            $this->kiemTra(ChiTietDonHang::query()->where('dong_goc_id', $dong->id)->lockForUpdate()->value('id') === null,
                'chi_tiet_don_hang_id', 'Máy đã trả hàng, không tiếp nhận bảo hành.');
            $this->kiemTra(PhieuBaoHanh::query()->where('chi_tiet_don_hang_id', $dong->id)->where('trang_thai', '!=', 'da_tra')->lockForUpdate()->value('id') === null,
                'chi_tiet_don_hang_id', 'Máy đang được giữ trong một phiếu bảo hành khác.');
            $seri = trim((string) ($d['so_seri'] ?? ''));
            $this->kiemTra($seri === '' || $dong->so_seri === null || $seri === $dong->so_seri, 'so_seri', 'Sê-ri không khớp với chứng từ bán hàng.');
            unset($d['tu_khoa']);
            $phieu = new PhieuBaoHanh;
            $phieu->forceFill([...$d, 'khach_hang_id' => $don->khach_hang_id, 'nguoi_tiep_nhan_id' => $nguoi->id,
                'ten_hang' => $dong->ten_hang, 'so_seri' => $dong->so_seri ?? ($seri ?: null), 'bao_hanh_den' => $dong->bao_hanh_den,
                'trang_thai' => 'tiep_nhan', 'tiep_nhan_luc' => now(),
            ])->save();
            $this->ghiLichSu($nguoi, $phieu, [], $phieu->getAttributes(), 'Tiếp nhận bảo hành');

            return $phieu;
        }, 5);
    }

    public function phanCong(User $nguoi, int $id, int $kyThuatVien): PhieuBaoHanh
    {
        return DB::transaction(function () use ($nguoi, $id, $kyThuatVien): PhieuBaoHanh {
            $p = PhieuBaoHanh::query()->lockForUpdate()->findOrFail($id);
            $this->choPhep($this->policy->xuLy($nguoi, $p) && $nguoi->activeRole()?->name !== 'Kỹ thuật viên');
            $this->kiemTra($p->trang_thai === 'tiep_nhan', 'trang_thai', 'Chỉ phân công khi phiếu đang tiếp nhận. Hãy tải lại phiếu.');
            $this->kiemTra($this->kyThuatVienHopLe($kyThuatVien, $p->donVi), 'nguoi_phu_trach_id', 'Chọn kỹ thuật viên đang hoạt động tại cửa hàng tiếp nhận.');
            $truoc = $p->getAttributes();
            $p->forceFill(['nguoi_phu_trach_id' => $kyThuatVien])->save();
            $this->ghiLichSu($nguoi, $p, $truoc, $p->getAttributes(), 'Phân công bảo hành');

            return $p;
        }, 5);
    }

    public function batDau(User $nguoi, int $id): PhieuBaoHanh
    {
        return $this->chuyen($nguoi, $id, 'tiep_nhan', 'dang_xu_ly', ['bat_dau_xu_ly_luc' => now()]);
    }

    public function choTra(User $nguoi, int $id, string $ketQua): PhieuBaoHanh
    {
        $d = Validator::make(['ket_qua_xu_ly' => trim($ketQua)], ['ket_qua_xu_ly' => ['required', 'string', 'max:5000']])->validate();

        return $this->chuyen($nguoi, $id, 'dang_xu_ly', 'cho_tra', $d + ['san_sang_tra_luc' => now()]);
    }

    public function traMay(User $nguoi, int $id, string $tenNhan): PhieuBaoHanh
    {
        $d = Validator::make(['ten_nguoi_nhan_lai' => trim($tenNhan)], ['ten_nguoi_nhan_lai' => ['required', 'string', 'max:255']])->validate();

        return $this->chuyen($nguoi, $id, 'cho_tra', 'da_tra', $d + ['tra_luc' => now(), 'nguoi_tra_id' => $nguoi->id]);
    }

    /** @param array<string, mixed> $d */
    private function chuyen(User $nguoi, int $id, string $tu, string $den, array $d): PhieuBaoHanh
    {
        return DB::transaction(function () use ($nguoi, $id, $tu, $den, $d): PhieuBaoHanh {
            $p = PhieuBaoHanh::query()->lockForUpdate()->findOrFail($id);
            $this->choPhep($den === 'da_tra' ? $this->policy->traMay($nguoi, $p) : $this->policy->xuLy($nguoi, $p));
            $this->kiemTra($p->trang_thai === $tu, 'trang_thai', 'Trạng thái phiếu đã thay đổi hoặc thao tác không đúng thứ tự. Hãy tải lại phiếu.');
            if ($den !== 'da_tra') {
                $this->kiemTra($p->nguoi_phu_trach_id !== null && $this->kyThuatVienHopLe($p->nguoi_phu_trach_id, $p->donVi),
                    'nguoi_phu_trach_id', 'Cần kỹ thuật viên đang hoạt động tại cửa hàng tiếp nhận.');
            }
            $truoc = $p->getAttributes();
            $p->forceFill($d + ['trang_thai' => $den])->save();
            $this->ghiLichSu($nguoi, $p, $truoc, $p->getAttributes(), PhieuBaoHanh::TRANG_THAI[$den]);

            return $p;
        }, 5);
    }

    private function kyThuatVienHopLe(int $id, OrgUnit $cuaHang): bool
    {
        $team = getPermissionsTeamId();
        try {
            $nguoi = User::query()->find($id);

            return $nguoi !== null && $nguoi->is_active && $nguoi->assignments()->where('org_unit_id', $cuaHang->id)->exists()
                && $nguoi->workAt($cuaHang)->activeRole()?->name === 'Kỹ thuật viên' && $nguoi->can('XuLy:PhieuBaoHanh');
        } finally {
            setPermissionsTeamId($team);
        }
    }

    /** @param array<string, mixed> $truoc
     * @param  array<string, mixed>  $sau
     */
    private function ghiLichSu(User $nguoi, PhieuBaoHanh $phieu, array $truoc, array $sau, string $moTa): void
    {
        activity('bao_hanh')->causedBy($nguoi)->performedOn($phieu)->withProperties(['old' => $truoc, 'attributes' => $sau])->log($moTa);
    }

    private function choPhep(bool $duoc): void
    {
        if (! $duoc) {
            throw new AuthorizationException('Bạn không có quyền thực hiện bảo hành tại cửa hàng này.');
        }
    }

    private function kiemTra(bool $hopLe, string $o, string $loi): void
    {
        if (! $hopLe) {
            throw ValidationException::withMessages([$o => $loi]);
        }
    }
}
