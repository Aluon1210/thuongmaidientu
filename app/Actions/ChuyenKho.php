<?php

namespace App\Actions;

use App\Models\BienThe;
use App\Models\PhieuChuyenKho;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Chuyen kho: lap, gui, duyet (dong thoi xuat), nhan. Ton chi doi qua GhiKho (thiet ke: kho-06).
 * Hang dang chuyen khong nam trong ton cua noi nao. Nhan thieu thi kiem ke o noi nhan (QD-06).
 */
class ChuyenKho
{
    public function __construct(private GhiKho $kho, private QuyTacDuyet $quyTac) {}

    /**
     * @param  array<string, mixed>  $duLieu  tu_don_vi_id, den_don_vi_id, ghi_chu, dong: [bien_the_id, so_luong]
     * @param  int|null  $id  null la tao phieu moi
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function luu(User $nguoi, array $duLieu, ?int $id = null): PhieuChuyenKho
    {
        $cu = $id === null ? null : $this->phieuCuaNguoiLap($nguoi, $id);

        if ($cu === null && ! $nguoi->can('create', PhieuChuyenKho::class)) {
            throw new AuthorizationException('Bạn không có quyền lập phiếu chuyển kho.');
        }

        $duLieu = Validator::make($duLieu, [
            'tu_don_vi_id' => ['required', 'integer'],
            'den_don_vi_id' => ['required', 'integer', 'different:tu_don_vi_id'],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
            'dong' => ['required', 'array', 'max:500'],
            'dong.*.bien_the_id' => ['required', 'integer', 'distinct', 'exists:bien_the,id'],
            'dong.*.so_luong' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'den_don_vi_id.different' => 'Nơi nhận phải khác nơi gửi.',
            'dong.required' => 'Phiếu phải có ít nhất một dòng hàng.',
            'dong.*.bien_the_id.distinct' => 'Mỗi mặt hàng chỉ một dòng, hãy gộp lại.',
        ], [
            'tu_don_vi_id' => 'nơi gửi', 'den_don_vi_id' => 'nơi nhận', 'ghi_chu' => 'ghi chú',
            'dong.*.bien_the_id' => 'mặt hàng', 'dong.*.so_luong' => 'số lượng',
        ])->validate();

        $tu = OrgUnit::query()->find((int) $duLieu['tu_don_vi_id']);
        if ($tu === null || ! $nguoi->canAccessUnit($tu)) {
            throw new AuthorizationException('Bạn không có quyền chuyển hàng từ đơn vị này.');
        }
        $den = OrgUnit::query()->find((int) $duLieu['den_don_vi_id']);
        $this->giuHang($tu, 'tu_don_vi_id');
        $this->giuHang($den, 'den_don_vi_id');
        // Truoc moi quy tac quyen: ca chu cung khong chuyen duoc giua hai nuoc.
        if ($tu->quoc_gia_id !== $den->quoc_gia_id) {
            throw ValidationException::withMessages(['den_don_vi_id' => 'Không chuyển kho giữa hai nước.']);
        }

        // Khac chuoi (hoac khong thuoc chuoi nao) thi nguoi lap phai bao trum ca noi nhan.
        $chuoi = $this->chuoiCua($tu);
        if (($chuoi === null || $chuoi !== $this->chuoiCua($den)) && ! $nguoi->canAccessUnit($den)) {
            throw new AuthorizationException('Chuyển sang chuỗi khác phải do người quản lý cả hai nơi lập.');
        }

        return DB::transaction(function () use ($nguoi, $duLieu, $cu): PhieuChuyenKho {
            $dau = [
                'tu_don_vi_id' => (int) $duLieu['tu_don_vi_id'],
                'den_don_vi_id' => (int) $duLieu['den_don_vi_id'],
                'ghi_chu' => $duLieu['ghi_chu'] ?? null,
                'updated_at' => now(),
            ];

            if ($cu === null) {
                $id = DB::table('phieu_chuyen_kho')->insertGetId($dau + ['nguoi_tao_id' => $nguoi->id, 'created_at' => now()]);
            } else {
                $id = $cu->id;
                $this->khoaPhieu($cu, ['ban_nhap']);
                DB::table('phieu_chuyen_kho')->where('id', $id)->update($dau);
                DB::table('chi_tiet_phieu_chuyen_kho')->where('phieu_chuyen_kho_id', $id)->delete();
            }

            DB::table('chi_tiet_phieu_chuyen_kho')->insert(array_map(fn (array $d): array => [
                'phieu_chuyen_kho_id' => $id, 'bien_the_id' => (int) $d['bien_the_id'], 'so_luong' => (int) $d['so_luong'],
            ], array_values($duLieu['dong'])));

            return PhieuChuyenKho::query()->findOrFail($id);
        }, 5);
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function gui(User $nguoi, int $id): PhieuChuyenKho
    {
        // Gui lai thi xoa dau vet lan tu choi truoc.
        return $this->doiTrangThai($this->phieuCuaNguoiLap($nguoi, $id), ['ban_nhap'], ['trang_thai' => 'cho_duyet', 'nguoi_duyet_id' => null, 'duyet_luc' => null]);
    }

    /**
     * Duyet dong thoi xuat: tru ton noi gui va chep gia von vao dong phieu.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function duyet(User $nguoi, int $id): PhieuChuyenKho
    {
        $phieu = $this->phieuChoDuyet($id);
        $this->giuHang($phieu->tuDonVi, 'tu_don_vi_id');
        $this->giuHang($phieu->denDonVi, 'den_don_vi_id');

        $this->quyTac->duyetPhieu('phieu_chuyen_kho', $id, $nguoi, 'dang_chuyen', function (\stdClass $khoa) use ($nguoi, $phieu): void {
            // Noi nhan doi giua luc kiem va luc khoa (nguoi lap sua sau khi bi tu choi).
            if ((int) $khoa->den_don_vi_id !== $phieu->den_don_vi_id) {
                $this->daXuLy();
            }

            $this->xuat($phieu->tu_don_vi_id, $phieu->id, $nguoi);
        }, 'tu_don_vi_id');

        return $phieu->refresh();
    }

    /**
     * Ve ban nhap de nguoi lap sua va gui lai.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tuChoi(User $nguoi, int $id): PhieuChuyenKho
    {
        $this->phieuChoDuyet($id);
        $this->quyTac->duyetPhieu('phieu_chuyen_kho', $id, $nguoi, 'ban_nhap', cotDonVi: 'tu_don_vi_id');

        return PhieuChuyenKho::query()->findOrFail($id);
    }

    /**
     * Noi nhan xac nhan: cong ton theo gia von da chep luc xuat.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function nhan(User $nguoi, int $id): PhieuChuyenKho
    {
        $phieu = PhieuChuyenKho::query()->with('denDonVi')->find($id) ?? $this->daXuLy();

        if (! $nguoi->can('Update:PhieuChuyenKho') || ! $nguoi->canAccessUnit($phieu->denDonVi)) {
            throw new AuthorizationException('Chỉ người ở nơi nhận mới nhận được hàng.');
        }

        return $this->doiTrangThai($phieu, ['dang_chuyen'], ['trang_thai' => 'da_nhan', 'nguoi_nhan_id' => $nguoi->id, 'nhan_luc' => now()], function () use ($nguoi, $phieu): void {
            $dong = DB::table('chi_tiet_phieu_chuyen_kho')->where('phieu_chuyen_kho_id', $phieu->id)->lockForUpdate()->get()
                ->mapWithKeys(fn (\stdClass $d): array => [(int) $d->bien_the_id => ['so_luong' => (int) $d->so_luong, 'gia_von' => (int) $d->gia_von]])
                ->all();

            $this->kho->ghi($phieu->den_don_vi_id, $dong, 'phieu_chuyen_kho', $phieu->id, $nguoi);
        });
    }

    /**
     * Chi huy duoc khi hang chua roi kho.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function huy(User $nguoi, int $id): PhieuChuyenKho
    {
        $phieu = PhieuChuyenKho::query()->with('tuDonVi')->find($id) ?? $this->daXuLy();

        if (! $nguoi->can('Update:PhieuChuyenKho') || ! $nguoi->canAccessUnit($phieu->tuDonVi)) {
            throw new AuthorizationException('Bạn không có quyền hủy phiếu này.');
        }

        return $this->doiTrangThai($phieu, ['ban_nhap', 'cho_duyet'], ['trang_thai' => 'da_huy']);
    }

    /**
     * Phieu cho ma $nguoi duyet duoc, trong pham vi dang lam viec. Cung luat voi duocDuyet.
     *
     * @return Builder<PhieuChuyenKho>
     */
    public function choDuyet(User $nguoi): Builder
    {
        return $this->quyTac->locDuyetDuoc(PhieuChuyenKho::query()->trongPhamVi($nguoi)->where('trang_thai', 'cho_duyet'), $nguoi, 'tu_don_vi_id', ['nguoi_tao_id']);
    }

    /** @return Collection<int, User> */
    public function nguoiNhanBao(PhieuChuyenKho $phieu): Collection
    {
        return $this->quyTac->nguoiNhanBao($phieu->tuDonVi, [$phieu->nguoi_tao_id]);
    }

    /** De an, hien nut Duyet va Tu choi. Khong goi lap tren tung dong danh sach. */
    public function duocDuyet(User $nguoi, PhieuChuyenKho $phieu): bool
    {
        return $phieu->trang_thai === 'cho_duyet' && $this->quyTac->duocDuyet($nguoi, $phieu->tuDonVi, $phieu->nguoi_tao_id);
    }

    /** Goi trong giao dich da khoa phieu. */
    private function xuat(int $tu, int $id, User $nguoi): void
    {
        // Khoa dong hang va dong ton truoc moi lan doc thuong (MariaDB loi 1020).
        $dong = DB::table('chi_tiet_phieu_chuyen_kho')->where('phieu_chuyen_kho_id', $id)->lockForUpdate()->get()->keyBy('bien_the_id');
        $ton = $this->kho->khoa($tu, $dong->keys());

        // Hang giu cho don truc tuyen cho xac nhan khong duoc mang di (KHO-20). Doc sau khi da khoa ton.
        $giu = GiuHang::theo([$tu], $dong->keys())[$tu] ?? [];

        foreach ($dong as $bienThe => $d) {
            $dangGiu = $giu[$bienThe] ?? 0;
            $con = max(0, (int) ($ton->get($bienThe)->so_luong ?? 0) - $dangGiu);
            if ($con < (int) $d->so_luong) {
                throw ValidationException::withMessages(['phieu' => sprintf(
                    '%s chỉ còn %d%s, không xuất được %d.', BienThe::query()->findOrFail($bienThe)->tenDayDu(), $con,
                    $dangGiu > 0 ? ", {$dangGiu} đang giữ cho đơn trực tuyến" : '', $d->so_luong,
                )]);
            }
        }

        $giaVon = $this->kho->ghi($tu, $dong->map(fn (\stdClass $d): array => ['so_luong' => -(int) $d->so_luong])->all(), 'phieu_chuyen_kho', $id, $nguoi);

        foreach ($giaVon as $bienThe => $gia) {
            DB::table('chi_tiet_phieu_chuyen_kho')->where('id', $dong[$bienThe]->id)->update(['gia_von' => $gia]);
        }
        DB::table('phieu_chuyen_kho')->where('id', $id)->update(['xuat_luc' => now()]);
    }

    /**
     * Khoa phieu, kiem trang thai, chay viec kem theo roi ghi trang thai moi.
     *
     * @param  list<string>  $tu
     * @param  array<string, mixed>  $moi
     */
    private function doiTrangThai(PhieuChuyenKho $phieu, array $tu, array $moi, ?Closure $kemTheo = null): PhieuChuyenKho
    {
        DB::transaction(function () use ($phieu, $tu, $moi, $kemTheo): void {
            $this->khoaPhieu($phieu, $tu);
            if ($kemTheo !== null) {
                $kemTheo();
            }
            DB::table('phieu_chuyen_kho')->where('id', $phieu->id)->update($moi + ['updated_at' => now()]);
        }, 5);

        return $phieu->refresh();
    }

    /**
     * Goi dau giao dich. Noi gui, noi nhan doi tu luc kiem quyen thi tu choi.
     *
     * @param  list<string>  $trangThai
     */
    private function khoaPhieu(PhieuChuyenKho $phieu, array $trangThai): void
    {
        $khoa = DB::table('phieu_chuyen_kho')->where('id', $phieu->id)->lockForUpdate()->first();

        if (! in_array($khoa?->trang_thai, $trangThai, true)
            || (int) $khoa->tu_don_vi_id !== $phieu->tu_don_vi_id || (int) $khoa->den_don_vi_id !== $phieu->den_don_vi_id) {
            $this->daXuLy();
        }
    }

    private function phieuCuaNguoiLap(User $nguoi, int $id): PhieuChuyenKho
    {
        $phieu = PhieuChuyenKho::query()->with('tuDonVi')->find($id) ?? $this->daXuLy();

        // Chi nguoi lap sua va gui: nho vay nguoi duyet khong the la nguoi vua sua noi dung.
        if ($phieu->nguoi_tao_id !== $nguoi->id || ! $nguoi->can('Update:PhieuChuyenKho') || ! $nguoi->canAccessUnit($phieu->tuDonVi)) {
            throw new AuthorizationException('Chỉ người lập mới sửa và gửi được phiếu này.');
        }

        return $phieu;
    }

    private function phieuChoDuyet(int $id): PhieuChuyenKho
    {
        return PhieuChuyenKho::query()->with(['tuDonVi', 'denDonVi'])->find($id) ?? $this->daXuLy();
    }

    private function giuHang(?OrgUnit $donVi, string $o): void
    {
        if ($donVi === null || ! $donVi->is_active || ! in_array($donVi->type, [OrgUnitType::Store, OrgUnitType::Warehouse], true)) {
            throw ValidationException::withMessages([$o => 'Chỉ cửa hàng và kho đang hoạt động mới chuyển và nhận hàng.']);
        }
    }

    private function chuoiCua(OrgUnit $donVi): ?int
    {
        return OrgUnit::query()->where('type', OrgUnitType::Chain)
            ->where('_lft', '<=', $donVi->_lft)->where('_rgt', '>=', $donVi->_rgt)->value('id');
    }

    private function daXuLy(): never
    {
        throw ValidationException::withMessages(['phieu' => 'Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.']);
    }
}
