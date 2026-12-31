<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Models\Anh;
use App\Modules\KhachHang\Support\ThongTinThanhVien;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mua va so lieu cua trang "Recap 2026" (OpenSpec tong-ket-nam-2026). Chi doc.
 * Don lay qua DonCuaKhach::truyVan() nen khach chi thay don cua minh. Tien la so khach thuc tra: tong tien cua don goc
 * da hoan thanh, tru cac don tra cua no. Hang tra tinh vao thang cua don da mua, nen khong thang nao am.
 *
 * @phpstan-type Mon array{ten: string, gia: int, sl: int, tien: int, ngay: string, thang: int, nam: int, anh: string|null, hinh: string, mau: list<string>}
 * @phpstan-type Ky array{nam: int, don: int, mon: int, tong: int, thang: list<int>, dat: list<Mon>, dong: list<Mon>, conNua: int, nhieu: array{ten: string, sl: int}, nhom: array{ten: string, phanTram: int, motMinh: bool}|null, lon: array{ngay: string, tien: int}|null}
 */
final class TongKetNam
{
    private const GIO = 'Asia/Ho_Chi_Minh';

    /** Day phoi cua moi ky hien nhieu nhat chung nay dong; cac con so van tinh du moi dong. */
    public const TOI_DA_DONG = 60;

    /** So mon dat nhat dua vao tiet muc sau rem; nam mon dau la bang vang. */
    public const TOI_DA_DAT = 12;

    /** Trong mua: tu 0 gio ngay dau den het ngay cuoi, gio Viet Nam. */
    public static function dangMo(): bool
    {
        return now()->gte(self::moc('tu')) && now()->lt(self::moc('den')->addDay());
    }

    /** Ngay cuoi con mo, vi du "05/02/2027". */
    public static function ngayCuoi(): string
    {
        return self::moc('den')->format('d/m/Y');
    }

    public static function nam(): int
    {
        return (int) config('tong-ket-nam.nam');
    }

    private static function moc(string $ten): CarbonImmutable
    {
        return CarbonImmutable::parse((string) config('tong-ket-nam.'.$ten), self::GIO)->startOfDay();
    }

    /** Don goc da hoan thanh den het nam tong ket ma khach duoc xem, o moi nuoc. */
    public static function donXong(User $khach): Builder
    {
        return DonCuaKhach::truyVan($khach)
            ->where('don_hang.trang_thai', 'hoan_thanh')
            ->whereNull('don_hang.don_goc_id')
            ->where('don_hang.hoan_thanh_luc', '<', CarbonImmutable::create(self::nam() + 1, 1, 1, 0, 0, 0, self::GIO)?->utc());
    }

    /**
     * Tong ket theo tung nam co mua hang (moi nhat truoc), them ky "tat ca" (nam = 0) khi mua o hai nam tro len.
     *
     * @return array{ky: list<Ky>, diem: array{so: int, tien: int}|null}|null null khi khach chua co mon nao
     */
    public static function cua(User $khach): ?array
    {
        $dong = self::dong($khach);
        if ($dong->isEmpty()) {
            return null;
        }

        $theoNam = $dong->groupBy('nam')->sortKeysDesc();
        $ky = $theoNam->map(fn (Collection $d, int $nam): array => self::ky($nam, $d))->values()->all();
        if (count($ky) > 1) {
            $ky[] = self::ky(0, $dong);
        }

        return ['ky' => array_values($ky), 'diem' => self::diem($khach)];
    }

    /**
     * Moi dong la mot phien ban voi mot gia trong mot don, con lai sau khi tru hang tra, theo thu tu mua.
     *
     * @return Collection<int, \stdClass>
     */
    private static function dong(User $khach): Collection
    {
        $don = self::donXong($khach)
            ->where('org_units.quoc_gia_id', NuocWeb::id())
            ->select(['don_hang.id', 'don_hang.tong_tien', 'don_hang.hoan_thanh_luc'])
            ->orderBy('don_hang.hoan_thanh_luc')->orderBy('don_hang.id')
            ->get();
        $idDon = $don->pluck('id')->all();

        $daHoan = DB::table('don_hang')->whereIntegerInRaw('don_goc_id', $idDon)->where('trang_thai', 'hoan_thanh')
            ->groupBy('don_goc_id')->selectRaw('don_goc_id, sum(tong_tien) as tien')->pluck('tien', 'don_goc_id');
        // Dong tra co so luong am, tro ve dong da ban.
        $daTra = DB::table('chi_tiet_don_hang as tra')->join('don_hang', 'don_hang.id', '=', 'tra.don_hang_id')
            ->whereIntegerInRaw('don_hang.don_goc_id', $idDon)->where('don_hang.trang_thai', 'hoan_thanh')
            ->groupBy('tra.dong_goc_id')->selectRaw('tra.dong_goc_id, sum(tra.so_luong) as so')->pluck('so', 'dong_goc_id');
        $chiTiet = DB::table('chi_tiet_don_hang as ct')
            ->join('bien_the', 'bien_the.id', '=', 'ct.bien_the_id')
            ->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->whereIntegerInRaw('ct.don_hang_id', $idDon)
            ->orderBy('ct.id')
            ->get(['ct.id', 'ct.don_hang_id as don', 'ct.bien_the_id', 'ct.ten_hang as ten', 'ct.so_luong as sl', 'ct.don_gia as gia',
                'san_pham.id as sp', 'san_pham.ten as tenSp', 'san_pham.nhom_hang_id as nhom', 'bien_the.anh_id', 'san_pham.anh_dai_dien_id'])
            ->each(function (\stdClass $ct) use ($daTra): void {
                $ct->sl += (int) ($daTra[$ct->id] ?? 0);
            })
            ->where('sl', '>', 0)
            ->groupBy('don');

        return self::ganHinh($don->flatMap(function (\stdClass $d) use ($daHoan, $chiTiet): Collection {
            // Hang bao hanh moi may mot dong trong don: gop lai theo phien ban va don gia.
            $conLai = $chiTiet->get($d->id, collect())->groupBy(fn (\stdClass $ct): string => $ct->bien_the_id.':'.$ct->gia)
                ->map(function (Collection $may): \stdClass {
                    $mot = $may->firstOrFail();
                    $mot->sl = $may->sum('sl');

                    return $mot;
                })->values();

            $luc = CarbonImmutable::parse($d->hoan_thanh_luc, 'UTC')->setTimezone(self::GIO);
            $thucTra = max(0, (int) $d->tong_tien + (int) ($daHoan[$d->id] ?? 0));
            $giaTri = $conLai->sum(fn (\stdClass $m): int => $m->gia * $m->sl);
            $dem = $truoc = 0;

            // Chia so thuc tra theo gia tri tung dong, tinh don de tong cac dong dung bang so thuc tra cua don.
            return $conLai->each(function (\stdClass $m) use ($luc, $thucTra, $giaTri, &$dem, &$truoc): void {
                $dem += $m->gia * $m->sl;
                $den = $giaTri > 0 ? (int) round($thucTra * $dem / $giaTri) : 0;
                $m->tien = $den - $truoc;
                $truoc = $den;
                [$m->nam, $m->thang, $m->ngay] = [$luc->year, $luc->month, $luc->format('d/m/Y')];
            });
        }));
    }

    /**
     * Anh cua phien ban, khong co thi anh dai dien cua san pham (nhu DonCuaKhach::mon), khong nua thi hinh ve theo nhom hang.
     *
     * @param  Collection<int, \stdClass>  $dong
     * @return Collection<int, \stdClass>
     */
    private static function ganHinh(Collection $dong): Collection
    {
        $ma = fn (\stdClass $m): int => (int) ($m->anh_id ?? $m->anh_dai_dien_id);
        $anh = Anh::query()->with('media')->whereIn('id', $dong->map($ma)->unique())->get()->keyBy('id');
        $nhom = DanhMucWeb::nhomCuaMon();

        return $dong->each(function (\stdClass $m) use ($ma, $anh, $nhom): void {
            $m->anh = $anh->get($ma($m))?->getFirstMediaUrl('tep', 'thu_nho') ?: null;
            ['ten' => $m->tenNhom, 'hinh' => $m->hinh, 'mau' => $m->mau] = $nhom[(int) $m->nhom] ?? $nhom[0];
        });
    }

    /**
     * @param  Collection<int, \stdClass>  $dong  xep theo thu tu mua
     * @return Ky
     */
    private static function ky(int $nam, Collection $dong): array
    {
        $tong = (int) $dong->sum('tien');
        $thang = $dong->groupBy('thang')->map(fn (Collection $d): int => (int) $d->sum('tien'));

        // Moi san pham mot lan, theo lan mua co don gia cao nhat; cung gia thi lan mua sau dung truoc.
        $sapDat = $dong->reverse()->sortByDesc('gia');
        $theoSp = $dong->groupBy('sp');
        $dat = $sapDat->unique('sp')->take(self::TOI_DA_DAT)
            ->map(fn (\stdClass $m): array => self::mon($m, (int) $theoSp[$m->sp]->sum('sl'), (int) $theoSp[$m->sp]->sum('tien')));

        $nhieu = $theoSp->map(fn (Collection $d): array => ['ten' => (string) $d->last()?->tenSp, 'sl' => (int) $d->sum('sl'), 'tien' => (int) $d->sum('tien')])
            ->sortBy([['sl', 'desc'], ['tien', 'desc']])->firstOrFail();
        $theoNhom = $dong->where('tenNhom', '!=', '')->groupBy('tenNhom')->map(fn (Collection $d): int => (int) $d->sum('tien'))->sortDesc();
        $lon = $dong->groupBy('don')->map(fn (Collection $d): array => ['ngay' => (string) $d->first()?->ngay, 'tien' => (int) $d->sum('tien')])
            ->reverse()->sortByDesc('tien')->first();

        return [
            'nam' => $nam,
            'don' => $dong->unique('don')->count(),
            'mon' => $theoSp->count(),
            'tong' => $tong,
            'thang' => array_map(fn (int $t): int => $thang[$t] ?? 0, range(1, 12)),
            'dat' => array_values($dat->all()),
            'dong' => array_values($dong->slice(-self::TOI_DA_DONG)->map(fn (\stdClass $m): array => self::mon($m, $m->sl, $m->tien))->all()),
            'conNua' => max(0, $dong->count() - self::TOI_DA_DONG),
            'nhieu' => ['ten' => $nhieu['ten'], 'sl' => $nhieu['sl']],
            // Mua bang diem hay duoc giam het thi khong co tien de so.
            'nhom' => $tong > 0 && $theoNhom->isNotEmpty() ? [
                'ten' => (string) $theoNhom->keys()->first(),
                'phanTram' => (int) round($theoNhom->first() * 100 / $tong),
                'motMinh' => $theoNhom->first() === $tong,
            ] : null,
            'lon' => ($lon['tien'] ?? 0) > 0 ? $lon : null,
        ];
    }

    /** @return Mon */
    private static function mon(\stdClass $m, int $soLuong, int $tien): array
    {
        return ['ten' => $m->ten, 'gia' => $m->gia, 'sl' => $soLuong, 'tien' => $tien, 'ngay' => $m->ngay, 'thang' => $m->thang, 'nam' => $m->nam,
            'anh' => $m->anh, 'hinh' => $m->hinh, 'mau' => $m->mau];
    }

    /**
     * Diem dang co va so tien doi duoc; null khi nuoc dang chon khong co diem thanh vien hoac khach chua co diem.
     *
     * @return array{so: int, tien: int}|null
     */
    private static function diem(User $khach): ?array
    {
        if (! in_array('diem_thanh_vien', config('quoc-gia.'.NuocWeb::ma().'.mo_dun'), true)) {
            return null;
        }
        $so = ThongTinThanhVien::khach($khach)?->diem() ?? 0;

        return $so > 0 ? ['so' => $so, 'tien' => $so * app(BusinessSettings::class)->loyalty_point_value] : null;
    }
}
