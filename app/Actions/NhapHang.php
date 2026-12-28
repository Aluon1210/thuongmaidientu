<?php

namespace App\Actions;

use App\Models\PhieuNhapHang;
use App\Models\SanPham;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Cho duy nhat ghi phieu nhap hang: luu ban nhap (may chu tinh tien va thue), hoan thanh, duyet va tu choi.
 */
class NhapHang
{
    public function __construct(private GhiKho $kho, private QuyTacDuyet $quyTac) {}

    /**
     * @param  array<string, mixed>  $duLieu  don_vi_id, nha_cung_cap_id, ghi_chu, dong: [bien_the_id, so_luong, gia_nhap, thue_suat]
     * @param  int|null  $id  null la tao phieu moi
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function luu(User $nguoi, array $duLieu, ?int $id = null): PhieuNhapHang
    {
        $cu = $id === null ? null : $this->phieuDuocSua($nguoi, $id);

        if ($cu === null && ! $nguoi->can('create', PhieuNhapHang::class)) {
            throw new AuthorizationException('Bạn không có quyền lập phiếu nhập.');
        }

        $duLieu = Validator::make($duLieu, [
            'don_vi_id' => ['required', 'integer'],
            'nha_cung_cap_id' => ['required', 'integer', Rule::exists('nha_cung_cap', 'id')->where('dang_hoat_dong', true)],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
            'dong' => ['required', 'array', 'max:500'],
            'dong.*.bien_the_id' => ['required', 'integer', 'distinct'],
            'dong.*.so_luong' => ['required', 'integer', 'min:1', 'max:1000000'],
            'dong.*.gia_nhap' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'dong.*.thue_suat' => ['nullable', Rule::in(array_keys(SanPham::THUE_SUAT))],
        ], [
            'nha_cung_cap_id.exists' => 'Nhà cung cấp không tồn tại hoặc đã ngừng hợp tác.',
            'dong.required' => 'Phiếu phải có ít nhất một dòng hàng.',
            'dong.*.bien_the_id.distinct' => 'Mỗi mặt hàng chỉ một dòng, hãy gộp lại.',
        ], [
            'don_vi_id' => 'đơn vị', 'nha_cung_cap_id' => 'nhà cung cấp', 'ghi_chu' => 'ghi chú',
            'dong.*.bien_the_id' => 'mặt hàng', 'dong.*.so_luong' => 'số lượng',
            'dong.*.gia_nhap' => 'giá nhập', 'dong.*.thue_suat' => 'thuế suất',
        ])->validate();

        $this->donViNhanHang($nguoi, (int) $duLieu['don_vi_id']);
        [$dong, $tienThue, $tongTien] = $this->tinh($duLieu['dong']);

        return DB::transaction(function () use ($nguoi, $duLieu, $cu, $dong, $tienThue, $tongTien): PhieuNhapHang {
            $dau = [
                'don_vi_id' => (int) $duLieu['don_vi_id'],
                'nha_cung_cap_id' => (int) $duLieu['nha_cung_cap_id'],
                'ghi_chu' => $duLieu['ghi_chu'] ?? null,
                'tong_tien' => $tongTien,
                'tien_thue' => $tienThue,
                'nguoi_sua_id' => $nguoi->id,
                'updated_at' => now(),
            ];

            if ($cu === null) {
                $id = DB::table('phieu_nhap_hang')->insertGetId($dau + ['nguoi_tao_id' => $nguoi->id, 'created_at' => now()]);
            } else {
                $id = (int) $this->khoaBanNhap($cu)->id;
                DB::table('phieu_nhap_hang')->where('id', $id)->update($dau);
                DB::table('chi_tiet_phieu_nhap_hang')->where('phieu_nhap_hang_id', $id)->delete();
            }

            DB::table('chi_tiet_phieu_nhap_hang')->insert(array_map(fn (array $d): array => $d + ['phieu_nhap_hang_id' => $id], $dong));

            return PhieuNhapHang::query()->findOrFail($id);
        }, 5);
    }

    /**
     * Gui ban nhap: tong tien (gom thue) khong vuot han muc thi ghi kho ngay, vuot thi chuyen cho duyet.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function hoanThanh(User $nguoi, int $id): PhieuNhapHang
    {
        $phieu = $this->phieuDuocSua($nguoi, $id);
        $this->donViNhanHang($nguoi, $phieu->don_vi_id);
        // Doc truoc giao dich: doc thuong ben trong roi moi khoa ton thi MariaDB bao loi 1020.
        $hanMuc = app(BusinessSettings::class)->purchase_approval_amount;

        DB::transaction(function () use ($nguoi, $phieu, $hanMuc): void {
            $khoa = $this->khoaBanNhap($phieu);
            // Gui lai thi xoa dau vet lan tu choi truoc.
            $moi = ['nguoi_duyet_id' => null, 'duyet_luc' => null, 'ly_do_tu_choi' => null, 'updated_at' => now()];

            if ((int) $khoa->tong_tien > $hanMuc) {
                $moi['trang_thai'] = 'cho_duyet';
            } else {
                $this->ghiKho($phieu->don_vi_id, $phieu->id, $nguoi);
                $moi += ['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()];
            }

            DB::table('phieu_nhap_hang')->where('id', $phieu->id)->update($moi);
        }, 5);

        return $phieu->refresh();
    }

    /**
     * Huy ban nhap lap thua, de no khong chan kiem ke.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function huy(User $nguoi, int $id): PhieuNhapHang
    {
        $phieu = $this->phieuDuocSua($nguoi, $id);

        DB::transaction(function () use ($nguoi, $phieu): void {
            $this->khoaBanNhap($phieu);
            DB::table('phieu_nhap_hang')->where('id', $phieu->id)->update(['trang_thai' => 'da_huy', 'nguoi_sua_id' => $nguoi->id, 'updated_at' => now()]);
        }, 5);

        return $phieu->refresh();
    }

    /**
     * Duyet phieu cho duyet: ghi kho trong cung giao dich.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function duyet(User $nguoi, int $id): PhieuNhapHang
    {
        return $this->xetDuyet($nguoi, $id, 'hoan_thanh', function (\stdClass $khoa) use ($nguoi): void {
            $this->ghiKho((int) $khoa->don_vi_id, (int) $khoa->id, $nguoi);
            DB::table('phieu_nhap_hang')->where('id', $khoa->id)->update(['hoan_thanh_luc' => now()]);
        });
    }

    /**
     * Tu choi phieu cho duyet: ve ban nhap de sua va gui lai.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tuChoi(User $nguoi, int $id, string $lyDo): PhieuNhapHang
    {
        Validator::make(['ly_do' => trim($lyDo)], ['ly_do' => ['required', 'string', 'max:255']], [], ['ly_do' => 'lý do'])->validate();

        return $this->xetDuyet($nguoi, $id, 'ban_nhap', function (\stdClass $khoa) use ($lyDo): void {
            DB::table('phieu_nhap_hang')->where('id', $khoa->id)->update(['ly_do_tu_choi' => trim($lyDo)]);
        });
    }

    /**
     * Phieu cho ma $nguoi duyet duoc, trong pham vi dang lam viec. Cung luat voi duocDuyet.
     *
     * @return Builder<PhieuNhapHang>
     */
    public function choDuyet(User $nguoi): Builder
    {
        return $this->quyTac->locDuyetDuoc(PhieuNhapHang::query()->trongPhamVi($nguoi)->where('trang_thai', 'cho_duyet'), $nguoi, 'don_vi_id', ['nguoi_tao_id', 'nguoi_sua_id']);
    }

    /** @return Collection<int, User> */
    public function nguoiNhanBao(PhieuNhapHang $phieu): Collection
    {
        return $this->quyTac->nguoiNhanBao($phieu->donVi, [$phieu->nguoi_tao_id, $phieu->nguoi_sua_id]);
    }

    /** De an, hien nut Duyet va Tu choi. Khong goi lap tren tung dong danh sach. */
    public function duocDuyet(User $nguoi, PhieuNhapHang $phieu): bool
    {
        return $phieu->trang_thai === 'cho_duyet'
            && $this->quyTac->duocDuyet($nguoi, $phieu->donVi, $phieu->nguoi_tao_id)
            && $this->quyTac->duocDuyet($nguoi, $phieu->donVi, $phieu->nguoi_sua_id);
    }

    /** @param  Closure(\stdClass): void  $kemTheo */
    private function xetDuyet(User $nguoi, int $id, string $trangThaiSau, Closure $kemTheo): PhieuNhapHang
    {
        $phieu = PhieuNhapHang::query()->with('donVi')->find($id) ?? $this->daXuLy();

        // QuyTacDuyet chi chan nguoi lap; nguoi sua cuoi cung khong tu duyet (chu thi duoc).
        if (! $this->quyTac->duocDuyet($nguoi, $phieu->donVi, $phieu->nguoi_sua_id)) {
            $this->quyTac->kiem($nguoi, $phieu->donVi);

            throw new AuthorizationException('Bạn không được tự duyệt phiếu mình lập hoặc sửa.');
        }

        if ($trangThaiSau === 'hoan_thanh' && ! $phieu->donVi->is_active) {
            throw ValidationException::withMessages(['don_vi_id' => 'Chỉ cửa hàng và kho đang hoạt động mới nhận hàng.']);
        }

        $this->quyTac->duyetPhieu('phieu_nhap_hang', $id, $nguoi, $trangThaiSau, function (\stdClass $khoa) use ($phieu, $kemTheo): void {
            // Phieu bi tu choi, sua roi gui lai giua luc kiem quyen va luc khoa.
            if ((int) $khoa->nguoi_sua_id !== (int) $phieu->nguoi_sua_id) {
                $this->daXuLy();
            }

            $kemTheo($khoa);
        });

        return $phieu->refresh();
    }

    /** Goi trong giao dich da khoa phieu. */
    private function ghiKho(int $donVi, int $id, User $nguoi): void
    {
        // Khoa ca dong hang: doc thuong truoc khi khoa ton thi MariaDB bao loi 1020.
        $dong = DB::table('chi_tiet_phieu_nhap_hang')->where('phieu_nhap_hang_id', $id)->lockForUpdate()->get()
            ->mapWithKeys(fn (\stdClass $d): array => [(int) $d->bien_the_id => ['so_luong' => (int) $d->so_luong, 'gia_von' => (int) $d->gia_nhap]])
            ->all();

        $this->kho->ghi($donVi, $dong, 'phieu_nhap_hang', $id, $nguoi);
    }

    private function phieuDuocSua(User $nguoi, int $id): PhieuNhapHang
    {
        $phieu = PhieuNhapHang::query()->with('donVi')->find($id) ?? $this->daXuLy();

        // Khong dung quy tac update: no gom ca trang thai, can bao "da xu ly" chu khong phai "khong co quyen".
        if (! $nguoi->can('Update:PhieuNhapHang') || ! $nguoi->canAccessUnit($phieu->donVi)) {
            throw new AuthorizationException('Bạn không có quyền với phiếu nhập này.');
        }

        return $phieu;
    }

    /** Goi trong giao dich: khoa phieu, chi nhan phieu con ban nhap va chua doi don vi tu luc kiem quyen. */
    private function khoaBanNhap(PhieuNhapHang $phieu): \stdClass
    {
        $khoa = DB::table('phieu_nhap_hang')->where('id', $phieu->id)->lockForUpdate()->first();

        if ($khoa?->trang_thai !== 'ban_nhap' || (int) $khoa->don_vi_id !== $phieu->don_vi_id) {
            $this->daXuLy();
        }

        return $khoa;
    }

    private function donViNhanHang(User $nguoi, int $id): void
    {
        $donVi = OrgUnit::query()->find($id);

        if ($donVi === null || ! $nguoi->canAccessUnit($donVi)) {
            throw new AuthorizationException('Bạn không có quyền nhập hàng cho đơn vị này.');
        }

        if (! $donVi->is_active || ! in_array($donVi->type, [OrgUnitType::Store, OrgUnitType::Warehouse], true)) {
            throw ValidationException::withMessages(['don_vi_id' => 'Chỉ cửa hàng và kho đang hoạt động mới nhận hàng.']);
        }
    }

    /**
     * Thue lam tron theo tung nhom thue suat; KCT, KKKNT la 0.
     *
     * @param  array<array<string, mixed>>  $dong  da qua kiem tra; khoa giu nguyen de bao loi dung dong
     * @return array{list<array{bien_the_id: int, so_luong: int, gia_nhap: int, thue_suat: string}>, int, int} dong, tien thue, tong tien
     */
    private function tinh(array $dong): array
    {
        $thueSuat = DB::table('bien_the')
            ->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->whereIn('bien_the.id', array_column($dong, 'bien_the_id'))
            ->where('bien_the.dang_hoat_dong', true)
            ->where('san_pham.dang_hoat_dong', true)
            ->pluck('san_pham.thue_suat', 'bien_the.id');

        $sach = $nhom = [];
        foreach ($dong as $i => $d) {
            $bienThe = (int) $d['bien_the_id'];
            if (! $thueSuat->has($bienThe)) {
                throw ValidationException::withMessages(["dong.$i.bien_the_id" => 'Mặt hàng không tồn tại hoặc đã ngừng bán.']);
            }

            $moi = [
                'bien_the_id' => $bienThe,
                'so_luong' => (int) $d['so_luong'],
                'gia_nhap' => (int) $d['gia_nhap'],
                'thue_suat' => (string) ($d['thue_suat'] ?? $thueSuat[$bienThe]),
            ];
            $sach[] = $moi;
            $nhom[$moi['thue_suat']] = ($nhom[$moi['thue_suat']] ?? 0) + $moi['so_luong'] * $moi['gia_nhap'];
        }

        $tienThue = self::tienThue($nhom);

        return [$sach, $tienThue, array_sum($nhom) + $tienThue];
    }

    /**
     * Lam tron theo tung nhom thue suat; KCT, KKKNT la 0. Man hinh dung chung de so xem truoc khop so luu.
     *
     * @param  array<int|string, int>  $nhom  thue suat => tien hang chua thue
     */
    public static function tienThue(array $nhom): int
    {
        $tienThue = 0;
        foreach ($nhom as $ma => $tien) {
            $tienThue += intdiv($tien * (int) $ma + 50, 100);
        }

        return $tienThue;
    }

    private function daXuLy(): never
    {
        throw ValidationException::withMessages(['phieu' => 'Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.']);
    }
}
