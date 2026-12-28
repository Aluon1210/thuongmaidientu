<?php

namespace App\Modules\Nen\Actions;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\StaffAssignment;
use App\Modules\Nen\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ai duoc duyet: dung chung cho ba viec kho can quan ly dong y (nghiep-vu.md muc 9.1).
 */
class QuyTacDuyet
{
    public const QUYEN = 'Duyet:ChungTu';

    /**
     * Xet moi phan cong, khong theo don vi dang chon.
     *
     * @param  int|null  $nguoiLapId  truyen vao thi nguoi lap khong duoc tu duyet, tru chu (QD-04)
     */
    public function duocDuyet(User $nguoi, OrgUnit $donVi, ?int $nguoiLapId = null): bool
    {
        if (! $nguoi->is_active) {
            return false;
        }

        $phanCong = $this->phanCong($nguoi);

        if ($phanCong->contains(fn (StaffAssignment $mot): bool => $mot->role->isOwner())) {
            return true;
        }

        return $nguoi->id !== $nguoiLapId && $phanCong->contains(
            fn (StaffAssignment $mot): bool => $mot->role->permissions->contains('name', self::QUYEN) && $mot->orgUnit->baoTrum($donVi),
        );
    }

    /**
     * Cung quy tac voi duocDuyet, viet thanh dieu kien truy van cho danh sach cho duyet. Sua mot ham thi sua ham kia.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $cotKhongTuDuyet  cot nguoi lap, nguoi sua: khong duoc la chinh $nguoi (tru chu)
     * @param  string|null  $cotDanhSach  cot JSON cac id cung khong tu duyet
     * @return Builder<TModel>
     */
    public function locDuyetDuoc(Builder $query, User $nguoi, string $cotDonVi, array $cotKhongTuDuyet, ?string $cotDanhSach = null): Builder
    {
        $phanCong = $nguoi->is_active ? $this->phanCong($nguoi) : collect();

        if ($phanCong->contains(fn (StaffAssignment $mot): bool => $mot->role->isOwner())) {
            return $query;
        }

        $donVi = $phanCong->filter(fn (StaffAssignment $mot): bool => $mot->role->permissions->contains('name', self::QUYEN))
            ->map(fn (StaffAssignment $mot): OrgUnit => $mot->orgUnit);

        if ($donVi->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        $query->where(function (Builder $q) use ($donVi, $cotDonVi): void {
            foreach ($donVi as $mot) {
                $q->orWhereIn($cotDonVi, OrgUnit::queryWithin($mot)->select('id'));
            }
        });

        foreach ($cotKhongTuDuyet as $cot) {
            $query->where(fn (Builder $q) => $q->whereNull($cot)->orWhere($cot, '!=', $nguoi->id));
        }

        if ($cotDanhSach !== null) {
            $query->where(fn (Builder $q) => $q->whereNull($cotDanhSach)->orWhereJsonDoesntContain($cotDanhSach, $nguoi->id));
        }

        return $query;
    }

    /**
     * Nguoi nhan chuong khi mot phieu chuyen sang cho duyet: nguoi duyet duoc (khong tinh chu); khong co ai thi bao chu.
     *
     * @param  array<int, int|null>  $khongTuDuyet  id nguoi lap, nguoi sua
     * @return Collection<int, User>
     */
    public function nguoiNhanBao(OrgUnit $donVi, array $khongTuDuyet): Collection
    {
        $co = fn (Closure $vaiTro): Collection => User::query()->where('is_active', true)
            ->whereKeyNot(array_filter($khongTuDuyet))
            ->whereHas('assignments', fn (Builder $q) => $q->whereHas('role', $vaiTro))
            ->get();

        $nguoi = $co(fn (Builder $r) => $r->whereHas('permissions', fn (Builder $p) => $p->where('name', self::QUYEN)))
            ->filter(fn (User $mot): bool => $this->duocDuyet($mot, $donVi))
            ->values();

        return $nguoi->isNotEmpty() ? $nguoi : $co(fn (Builder $r) => $r->where('name', Role::OWNER));
    }

    /** @return Collection<int, StaffAssignment> */
    private function phanCong(User $nguoi): Collection
    {
        return $nguoi->assignments()->with(['orgUnit', 'role.permissions'])->get();
    }

    /**
     * @throws AuthorizationException
     */
    public function kiem(User $nguoi, OrgUnit $donVi, ?int $nguoiLapId = null): void
    {
        if (! $this->duocDuyet($nguoi, $donVi, $nguoiLapId)) {
            throw new AuthorizationException($nguoi->id === $nguoiLapId
                ? 'Bạn không được tự duyệt phiếu mình lập.'
                : 'Bạn không có quyền duyệt việc của đơn vị này.');
        }
    }

    /**
     * Duyet mot phieu kho dang cho_duyet: nhap hang, chuyen kho hoac kiem ke.
     *
     * @param  Closure(\stdClass): void|null  $kemTheo  chay trong cung giao dich, nhan dong phieu da khoa;
     *                                                  co ghi kho thi goi GhiKho truoc moi lan doc thuong
     * @param  string  $cotDonVi  cot don vi dung de xet pham vi
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function duyetPhieu(string $bang, int $id, User $nguoi, string $trangThaiSau, ?Closure $kemTheo = null, string $cotDonVi = 'don_vi_id'): void
    {
        // Kiem quyen truoc giao dich: doc thuong ben trong roi moi khoa ton thi MariaDB bao loi 1020.
        $phieu = DB::table($bang)->where('id', $id)->first() ?? $this->daXuLy();
        $this->kiem($nguoi, OrgUnit::query()->whereKey($phieu->{$cotDonVi})->firstOrFail(), (int) $phieu->nguoi_tao_id);

        DB::transaction(function () use ($bang, $id, $nguoi, $trangThaiSau, $kemTheo, $cotDonVi, $phieu): void {
            $khoa = DB::table($bang)->where('id', $id)->lockForUpdate()->first();

            // Don vi va nguoi lap da kiem o ngoai: phieu doi giua chung thi tu choi.
            if ($khoa?->trang_thai !== 'cho_duyet' || $khoa->{$cotDonVi} !== $phieu->{$cotDonVi} || $khoa->nguoi_tao_id !== $phieu->nguoi_tao_id) {
                $this->daXuLy();
            }

            DB::table($bang)->where('id', $id)->update([
                'trang_thai' => $trangThaiSau,
                'nguoi_duyet_id' => $nguoi->id,
                'duyet_luc' => now(),
                'updated_at' => now(),
            ]);

            if ($kemTheo !== null) {
                $kemTheo($khoa);
            }
        }, 5);
    }

    private function daXuLy(): never
    {
        throw ValidationException::withMessages(['phieu' => 'Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.']);
    }
}
