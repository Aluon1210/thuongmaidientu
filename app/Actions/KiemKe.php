<?php

namespace App\Actions;

use App\Models\BienThe;
use App\Models\PhieuKiemKe;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Kiem ke: chup so he thong, ghi so dem, duyet roi cong phan chenh lech qua GhiKho (thiet ke: kho-11).
 * Chenh lech = so dem - so he thong luc dem, nen ban hang trong luc dem hay cho duyet khong lam sai.
 * Hang ve ma chua vao so thi khong duoc dem, neu khong se cong hai lan (chanHangChuaVaoSo).
 * Hang vao so sau luc dem thi phai dem lai truoc khi gui, duyet (chanHangVaoSoSauDem).
 */
class KiemKe
{
    public function __construct(private GhiKho $kho, private QuyTacDuyet $quyTac) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function batDau(User $nguoi, int $donVi, ?string $ghiChu = null): PhieuKiemKe
    {
        $noi = OrgUnit::query()->find($donVi);

        if (! $nguoi->can('create', PhieuKiemKe::class) || $noi === null || ! $nguoi->canAccessUnit($noi)) {
            throw new AuthorizationException('Bạn không có quyền kiểm kê ở đơn vị này.');
        }
        if (! $noi->is_active || ! in_array($noi->type, [OrgUnitType::Store, OrgUnitType::Warehouse], true)) {
            throw ValidationException::withMessages(['don_vi_id' => 'Chỉ kiểm kê cửa hàng và kho đang hoạt động.']);
        }
        Validator::make(['ghi_chu' => $ghiChu], ['ghi_chu' => ['nullable', 'string', 'max:255']], [], ['ghi_chu' => 'ghi chú'])->validate();

        $id = DB::transaction(function () use ($nguoi, $donVi, $ghiChu): int {
            // Khoa dong don vi: hai nguoi bam cung luc thi nguoi sau thay phieu cua nguoi truoc.
            DB::table('org_units')->where('id', $donVi)->lockForUpdate()->value('id');

            if (DB::table('phieu_kiem_ke')->where('don_vi_id', $donVi)->whereIn('trang_thai', ['ban_nhap', 'cho_duyet'])->exists()) {
                throw ValidationException::withMessages(['don_vi_id' => 'Đơn vị này đang có phiếu kiểm kê chưa xong. Làm tiếp hoặc hủy phiếu đó.']);
            }

            $id = DB::table('phieu_kiem_ke')->insertGetId([
                'don_vi_id' => $donVi, 'loai' => 'kiem_ke', 'ghi_chu' => $ghiChu, 'nguoi_tao_id' => $nguoi->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('chi_tiet_phieu_kiem_ke')->insertUsing(
                ['phieu_kiem_ke_id', 'bien_the_id', 'so_luong_he_thong'],
                DB::table('ton_kho')->where('don_vi_id', $donVi)->orderBy('bien_the_id')->selectRaw('?, bien_the_id, so_luong', [$id]),
            );

            return $id;
        }, 5);

        return PhieuKiemKe::query()->findOrFail($id);
    }

    /**
     * Ghi so TONG cua dong. Chi gui dong vua dem: so he thong luc dem lay vao luc luu. Dong co so khong doi thi giu nguyen.
     *
     * @param  array<int, int|null>  $dem  id bien the => so dem; null la bo dem
     * @param  array<int, int|null>|null  $soCu  so nguoi dung dang thay; khac so dang luu thi khong ghi dong nao
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function ghiSoDem(User $nguoi, int $id, array $dem, ?array $soCu = null): PhieuKiemKe
    {
        $phieu = $this->phieuDuocSua($nguoi, $id);
        Validator::make(['dem' => $dem, 'so_cu' => $soCu], [
            'dem' => ['required', 'array', 'max:2000'],
            'dem.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'so_cu.*' => ['nullable', 'integer'],
        ], [], ['dem' => 'số đếm', 'dem.*' => 'số đếm', 'so_cu.*' => 'số đang thấy'])->validate();

        return $this->luuDem($nguoi, $phieu, array_keys($dem), function (array $dangCo) use ($dem, $soCu): array {
            foreach ($soCu === null ? [] : array_keys($dem) as $bienThe) {
                // Thieu khoa la nguoi dung thay "chua dem".
                $thay = isset($soCu[$bienThe]) ? (int) $soCu[$bienThe] : null;
                if ($thay !== ($dangCo[$bienThe] ?? null)) {
                    throw ValidationException::withMessages(['dem' => BienThe::query()->findOrFail($bienThe)->tenDayDu().' vừa được người khác đếm. Tải lại phiếu rồi nhập lại.']);
                }
            }

            return $dem;
        });
    }

    /**
     * Cong them vao so dang co (chua dem la 0), an toan khi hai nguoi cung quet.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function congSoDem(User $nguoi, int $id, int $bienThe, int $them = 1): PhieuKiemKe
    {
        $phieu = $this->phieuDuocSua($nguoi, $id);
        Validator::make(['dem' => $them], ['dem' => ['integer', 'min:1', 'max:1000000']], [], ['dem' => 'số đếm thêm'])->validate();

        return $this->luuDem($nguoi, $phieu, [$bienThe], function (array $dangCo) use ($bienThe, $them): array {
            $tong = ($dangCo[$bienThe] ?? 0) + $them;
            if ($tong > 1000000) {
                throw ValidationException::withMessages(['dem' => 'Số đếm không được quá 1.000.000.']);
            }

            return [$bienThe => $tong];
        }, congDon: true);
    }

    /**
     * Phan ghi chung. $tinh nhan so dang luu (da khoa) va tra ve so moi.
     *
     * @param  list<int|string>  $bienTheIds
     * @param  Closure(array<int, int|null>): array<int, int|null>  $tinh
     * @param  bool  $congDon  cong them vao so cu thi giu moc so kho cu, vi phan da dem khong duoc dem lai
     */
    private function luuDem(User $nguoi, PhieuKiemKe $phieu, array $bienTheIds, Closure $tinh, bool $congDon = false): PhieuKiemKe
    {
        // whereKey ep chuoi "12abc" thanh 12 nen phai chan khoa khong phai so nguyen.
        $ids = array_values(array_filter($bienTheIds, is_int(...)));
        if ($ids !== $bienTheIds || BienThe::query()->whereKey($ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['dem' => 'Có mặt hàng không tồn tại.']);
        }

        DB::transaction(function () use ($nguoi, $phieu, $ids, $tinh, $congDon): void {
            $daDem = json_decode((string) $this->khoaPhieu($phieu, 'ban_nhap')->nguoi_dem, true) ?? [];
            sort($ids);
            $ton = $this->kho->khoa($phieu->don_vi_id, $ids);
            $cu = DB::table('chi_tiet_phieu_kiem_ke')->where('phieu_kiem_ke_id', $phieu->id)
                ->whereIn('bien_the_id', $ids)->lockForUpdate()->get()->keyBy('bien_the_id');
            $dangCo = $cu->map(fn (\stdClass $d): ?int => $d->so_luong_dem === null ? null : (int) $d->so_luong_dem)->all();
            $cuoi = DB::table('bien_dong_kho')->where('don_vi_id', $phieu->don_vi_id)->whereIn('bien_the_id', $ids)
                ->groupBy('bien_the_id')->selectRaw('bien_the_id, max(id) as id')->pluck('id', 'bien_the_id');
            $moi = [];
            $coDoi = false;

            foreach ($tinh($dangCo) as $bienThe => $so) {
                $so = $so === null ? null : (int) $so;
                $dong = $cu->get($bienThe);

                if ($so === ($dangCo[$bienThe] ?? null)) {
                    continue;
                }
                $coDoi = true;

                $ghi = ['so_luong_dem' => $so, 'so_luong_he_thong_luc_dem' => $so === null ? null : (int) ($ton->get($bienThe)->so_luong ?? 0)];
                if (! $congDon || ($dangCo[$bienThe] ?? null) === null) {
                    $ghi['bien_dong_cuoi_id'] = $so === null ? null : (int) ($cuoi[$bienThe] ?? 0);
                }
                if ($dong === null) {
                    // Hang khong co tren phieu luc bat dau.
                    $moi[] = ['phieu_kiem_ke_id' => $phieu->id, 'bien_the_id' => $bienThe, 'so_luong_he_thong' => 0] + $ghi;
                } else {
                    DB::table('chi_tiet_phieu_kiem_ke')->where('id', $dong->id)->update($ghi);
                }
            }

            $this->chanHangChuaVaoSo($phieu->don_vi_id, array_keys(array_filter($tinh($dangCo), fn ($so, $bienThe): bool => $so !== null && (int) $so !== ($dangCo[$bienThe] ?? null), ARRAY_FILTER_USE_BOTH)));
            DB::table('chi_tiet_phieu_kiem_ke')->insert($moi);
            // Luu lai ma khong doi so nao thi khong thanh nguoi dem.
            if ($coDoi) {
                DB::table('phieu_kiem_ke')->where('id', $phieu->id)->update([
                    'nguoi_sua_id' => $nguoi->id, 'updated_at' => now(),
                    'nguoi_dem' => json_encode(array_values(array_unique([...$daDem, $nguoi->id]))),
                ]);
            }
        }, 5);

        return $phieu->refresh();
    }

    /**
     * Khong dong nao lech thi hoan thanh luon; lech thi cho duyet.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function gui(User $nguoi, int $id): PhieuKiemKe
    {
        $phieu = $this->phieuDuocSua($nguoi, $id);

        DB::transaction(function () use ($phieu): void {
            $this->khoaPhieu($phieu, 'ban_nhap');
            $dong = $this->dongDaDem($phieu->id);

            if ($dong->isEmpty()) {
                throw ValidationException::withMessages(['phieu' => 'Chưa đếm mặt hàng nào.']);
            }

            $lech = $this->lech($dong);
            $moi = ['nguoi_duyet_id' => null, 'duyet_luc' => null, 'ly_do_tu_choi' => null, 'updated_at' => now()];

            if ($lech === []) {
                $moi += ['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()];
            } else {
                // Bao som hang thua chua co gia von, luc nguoi dem con sua duoc.
                $ton = $this->kho->khoa($phieu->don_vi_id, array_keys($lech));
                foreach (array_filter($lech, fn (int $chenh): bool => $chenh > 0) as $bienThe => $chenh) {
                    $this->giaVon($phieu->don_vi_id, $bienThe, $ton->get($bienThe));
                }
                $moi += ['trang_thai' => 'cho_duyet'];
            }
            // Sau cac lan khoa (MariaDB loi 1020); bi chan thi ca giao dich quay lui.
            $this->chanHangChuaVaoSo($phieu->don_vi_id, $dong->pluck('bien_the_id')->all());
            $this->chanHangVaoSoSauDem($phieu->don_vi_id, $phieu->id);

            DB::table('phieu_kiem_ke')->where('id', $phieu->id)->update($moi);
        }, 5);

        return $phieu->refresh();
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function duyet(User $nguoi, int $id): PhieuKiemKe
    {
        $canhBao = [];
        $phieu = $this->xetDuyet($nguoi, $id, 'hoan_thanh', function (\stdClass $khoa) use ($nguoi, &$canhBao): void {
            $donVi = (int) $khoa->don_vi_id;
            $dong = $this->dongDaDem((int) $khoa->id);
            $lech = $this->lech($dong);
            $ton = $this->kho->khoa($donVi, array_keys($lech));
            $this->chanHangChuaVaoSo($donVi, $dong->pluck('bien_the_id')->all());
            $this->chanHangVaoSoSauDem($donVi, (int) $khoa->id);
            $ghi = [];

            foreach ($lech as $bienThe => $chenh) {
                $con = (int) ($ton->get($bienThe)->so_luong ?? 0);
                if ($con + $chenh < 0) {
                    throw ValidationException::withMessages(['phieu' => sprintf(
                        '%s chỉ còn %d, không trừ được %d cái thiếu. Từ chối phiếu để đếm lại.',
                        BienThe::query()->findOrFail($bienThe)->tenDayDu(), $con, -$chenh,
                    )]);
                }
                $ghi[$bienThe] = $chenh > 0
                    ? ['so_luong' => $chenh, 'gia_von' => $this->giaVon($donVi, $bienThe, $ton->get($bienThe))]
                    : ['so_luong' => $chenh];
            }

            if ($ghi !== []) {
                $this->kho->ghi($donVi, $ghi, 'phieu_kiem_ke', (int) $khoa->id, $nguoi);
            }
            $canhBao = $this->thieuChoDonWeb($donVi, $lech, $ton);
            DB::table('phieu_kiem_ke')->where('id', $khoa->id)->update(['hoan_thanh_luc' => now()]);
        });
        $phieu->canhBao = $canhBao;

        return $phieu;
    }

    /**
     * So dem la that nen khong chan; chi bao mat hang khong con du cho don truc tuyen cho xac nhan (KHO-20).
     *
     * @param  array<int, int>  $lech
     * @param  Collection<int|string, \stdClass>  $ton  ton truoc khi ghi, da khoa
     * @return list<string>
     */
    private function thieuChoDonWeb(int $donVi, array $lech, Collection $ton): array
    {
        $giu = GiuHang::theo([$donVi], array_keys($lech))[$donVi] ?? [];
        $canhBao = [];

        foreach ($lech as $bienThe => $chenh) {
            $sau = (int) ($ton->get($bienThe)->so_luong ?? 0) + $chenh;
            if ($sau < ($giu[$bienThe] ?? 0)) {
                $canhBao[] = sprintf('%s còn %d, ít hơn %d đang giữ cho đơn trực tuyến.',
                    BienThe::query()->findOrFail($bienThe)->tenDayDu(), $sau, $giu[$bienThe]);
            }
        }

        return $canhBao;
    }

    /**
     * Ve ban nhap va xoa so dem cua dong lech de dem lai.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tuChoi(User $nguoi, int $id, string $lyDo): PhieuKiemKe
    {
        Validator::make(['ly_do' => trim($lyDo)], ['ly_do' => ['required', 'string', 'max:255']], [], ['ly_do' => 'lý do'])->validate();

        return $this->xetDuyet($nguoi, $id, 'ban_nhap', function (\stdClass $khoa) use ($lyDo): void {
            DB::table('chi_tiet_phieu_kiem_ke')->where('phieu_kiem_ke_id', $khoa->id)
                ->whereColumn('so_luong_dem', '<>', 'so_luong_he_thong_luc_dem')
                ->update(['so_luong_dem' => null, 'so_luong_he_thong_luc_dem' => null, 'bien_dong_cuoi_id' => null]);
            DB::table('phieu_kiem_ke')->where('id', $khoa->id)->update(['ly_do_tu_choi' => trim($lyDo)]);
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function huy(User $nguoi, int $id): PhieuKiemKe
    {
        $phieu = $this->phieuDuocSua($nguoi, $id);

        DB::transaction(function () use ($phieu): void {
            $this->khoaPhieu($phieu, 'ban_nhap');
            DB::table('phieu_kiem_ke')->where('id', $phieu->id)->update(['trang_thai' => 'da_huy', 'updated_at' => now()]);
        }, 5);

        return $phieu->refresh();
    }

    /**
     * Phieu cho ma $nguoi duyet duoc, trong pham vi dang lam viec. Cung luat voi duocDuyet.
     *
     * @return Builder<PhieuKiemKe>
     */
    public function choDuyet(User $nguoi): Builder
    {
        return $this->quyTac->locDuyetDuoc(PhieuKiemKe::query()->trongPhamVi($nguoi)->where('trang_thai', 'cho_duyet'), $nguoi, 'don_vi_id', ['nguoi_tao_id', 'nguoi_sua_id'], 'nguoi_dem');
    }

    /** @return EloquentCollection<int, User> */
    public function nguoiNhanBao(PhieuKiemKe $phieu): EloquentCollection
    {
        return $this->quyTac->nguoiNhanBao($phieu->donVi, [$phieu->nguoi_tao_id, ...$this->nguoiGhiSo($phieu)]);
    }

    /** De an, hien nut Duyet va Tu choi. Khong goi lap tren tung dong danh sach. */
    public function duocDuyet(User $nguoi, PhieuKiemKe $phieu): bool
    {
        return $phieu->trang_thai === 'cho_duyet'
            && $this->quyTac->duocDuyet($nguoi, $phieu->donVi, $phieu->nguoi_tao_id)
            && $this->khongTuDem($nguoi, $phieu);
    }

    /** @return list<int|null> nguoi dem cuoi (phieu cu chua co nguoi_dem) va moi nguoi tung ghi so */
    private function nguoiGhiSo(PhieuKiemKe $phieu): array
    {
        return [$phieu->nguoi_sua_id, ...$phieu->nguoi_dem ?? []];
    }

    /** Duyet duoc o don vi, va da ghi so dem thi chi chu duoc. */
    private function khongTuDem(User $nguoi, PhieuKiemKe $phieu): bool
    {
        return $this->quyTac->duocDuyet($nguoi, $phieu->donVi, in_array($nguoi->id, $this->nguoiGhiSo($phieu), true) ? $nguoi->id : null);
    }

    /** @param  Closure(\stdClass): void  $kemTheo */
    private function xetDuyet(User $nguoi, int $id, string $trangThaiSau, Closure $kemTheo): PhieuKiemKe
    {
        $phieu = PhieuKiemKe::query()->with('donVi')->find($id) ?? $this->daXuLy();

        // QuyTacDuyet chi chan nguoi lap; ai da ghi so dem cung khong tu duyet (chu thi duoc).
        if (! $this->khongTuDem($nguoi, $phieu)) {
            $this->quyTac->kiem($nguoi, $phieu->donVi);

            throw new AuthorizationException('Bạn không được tự duyệt phiếu mình lập hoặc đếm.');
        }

        $this->quyTac->duyetPhieu('phieu_kiem_ke', $id, $nguoi, $trangThaiSau, function (\stdClass $khoa) use ($phieu, $kemTheo): void {
            // Phieu bi tu choi, dem lai roi gui lai giua luc kiem quyen va luc khoa.
            if ((int) $khoa->nguoi_sua_id !== (int) $phieu->nguoi_sua_id || $khoa->nguoi_dem !== $phieu->getRawOriginal('nguoi_dem')) {
                $this->daXuLy();
            }

            $kemTheo($khoa);
        });

        return $phieu->refresh();
    }

    private function phieuDuocSua(User $nguoi, int $id): PhieuKiemKe
    {
        $phieu = PhieuKiemKe::query()->with('donVi')->find($id) ?? $this->daXuLy();

        if (! $nguoi->can('Update:PhieuKiemKe') || ! $nguoi->canAccessUnit($phieu->donVi)) {
            throw new AuthorizationException('Bạn không có quyền với phiếu kiểm kê này.');
        }

        return $phieu;
    }

    /** Goi dau giao dich: khoa phieu truoc moi lan doc thuong (MariaDB loi 1020). */
    private function khoaPhieu(PhieuKiemKe $phieu, string $trangThai): \stdClass
    {
        $dong = DB::table('phieu_kiem_ke')->where('id', $phieu->id)->lockForUpdate()->first();

        return $dong?->trang_thai === $trangThai ? $dong : $this->daXuLy();
    }

    /**
     * Phieu nhap chua hoan thanh va phieu chuyen den chua nhan: hang co the da nam tren ke ma ton chua cong.
     *
     * @param  array<int, mixed>  $bienThe
     *
     * @throws ValidationException
     */
    private function chanHangChuaVaoSo(int $donVi, array $bienThe): void
    {
        $nguon = [
            'Phiếu nhập' => DB::table('phieu_nhap_hang as p')->join('chi_tiet_phieu_nhap_hang as d', 'd.phieu_nhap_hang_id', '=', 'p.id')
                ->where('p.don_vi_id', $donVi)->whereIn('p.trang_thai', ['ban_nhap', 'cho_duyet']),
            'Phiếu chuyển' => DB::table('phieu_chuyen_kho as p')->join('chi_tiet_phieu_chuyen_kho as d', 'd.phieu_chuyen_kho_id', '=', 'p.id')
                ->where('p.den_don_vi_id', $donVi)->where('p.trang_thai', 'dang_chuyen'),
        ];

        foreach ($nguon as $loai => $truyVan) {
            $dong = $truyVan->whereIn('d.bien_the_id', $bienThe)->orderBy('p.id')->first(['p.id', 'd.bien_the_id']);

            if ($dong !== null) {
                throw ValidationException::withMessages(['phieu' => sprintf(
                    '%s còn nằm trên %s #%d chưa xong. %s trước rồi mới đếm mặt hàng này; đã có số đếm thì bấm "Bỏ đếm" ở dòng đó và đếm lại.',
                    BienThe::query()->findOrFail((int) $dong->bien_the_id)->tenDayDu(), $loai, $dong->id,
                    $loai === 'Phiếu nhập' ? 'Hoàn thành hoặc hủy phiếu đó' : 'Nhận hàng của phiếu đó',
                )]);
            }
        }
    }

    /**
     * Nhap, nhan chuyen, ton dau ky vao so sau luc dem: so he thong luc dem chua co lo nay, duyet se cong lan nua.
     * Ban hang va hang tra tu don khong chan (kho-11).
     *
     * @throws ValidationException
     */
    private function chanHangVaoSoSauDem(int $donVi, int $phieu): void
    {
        $dong = DB::table('chi_tiet_phieu_kiem_ke as d')
            ->join('bien_dong_kho as b', fn ($j) => $j->on('b.bien_the_id', '=', 'd.bien_the_id')->on('b.id', '>', 'd.bien_dong_cuoi_id'))
            ->where('d.phieu_kiem_ke_id', $phieu)->where('b.don_vi_id', $donVi)
            ->where('b.so_luong', '>', 0)->where('b.loai_chung_tu', '<>', 'don_hang')
            ->orderBy('b.id')->first(['b.bien_the_id', 'b.loai_chung_tu', 'b.chung_tu_id']);

        if ($dong !== null) {
            throw ValidationException::withMessages(['phieu' => sprintf(
                '%s được cộng tồn bởi %s #%d sau lúc đếm. Bấm "Bỏ đếm" ở dòng mặt hàng này rồi đếm lại.',
                BienThe::query()->findOrFail((int) $dong->bien_the_id)->tenDayDu(),
                ['phieu_nhap_hang' => 'Phiếu nhập', 'phieu_chuyen_kho' => 'Phiếu chuyển'][$dong->loai_chung_tu] ?? 'Phiếu tồn đầu kỳ',
                $dong->chung_tu_id,
            )]);
        }
    }

    /** @return Collection<int, \stdClass> dong da dem, da khoa */
    private function dongDaDem(int $phieu): Collection
    {
        return DB::table('chi_tiet_phieu_kiem_ke')->where('phieu_kiem_ke_id', $phieu)
            ->whereNotNull('so_luong_dem')->lockForUpdate()->get();
    }

    /**
     * @param  Collection<int, \stdClass>  $dong
     * @return array<int, int> id bien the => chenh lech khac 0
     */
    private function lech(Collection $dong): array
    {
        return $dong->mapWithKeys(fn (\stdClass $d): array => [(int) $d->bien_the_id => (int) $d->so_luong_dem - (int) $d->so_luong_he_thong_luc_dem])
            ->filter()
            ->all();
    }

    /**
     * Gia von cua hang thua: binh quan cua don vi; don vi chua tung co thi binh quan noi khac.
     * Goi sau khi da khoa dong ton.
     */
    private function giaVon(int $donVi, int $bienThe, ?\stdClass $ton): int
    {
        // Da co so kho thi binh quan 0 la gia that (hang tang).
        if (DB::table('bien_dong_kho')->where(['don_vi_id' => $donVi, 'bien_the_id' => $bienThe])->exists()) {
            return (int) ($ton->gia_von_binh_quan ?? 0);
        }

        $gia = DB::table('ton_kho')->where('bien_the_id', $bienThe)->where('gia_von_binh_quan', '>', 0)
            ->orderByDesc('updated_at')->value('gia_von_binh_quan');

        return (int) ($gia ?? throw ValidationException::withMessages(['phieu' => BienThe::query()->findOrFail($bienThe)->tenDayDu().' đếm thừa nhưng chưa có giá vốn. Nhập bằng phiếu nhập hoặc tồn đầu kỳ rồi đếm lại mặt hàng này.']));
    }

    private function daXuLy(): never
    {
        throw ValidationException::withMessages(['phieu' => 'Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.']);
    }
}
