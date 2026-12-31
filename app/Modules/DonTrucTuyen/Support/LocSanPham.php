<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Models\GiaBanTheoNuoc;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Loc, sap xep, phan trang va dem san pham dang ban ngay trong truy van (the WEB-11).
 * Chi tra id va so dem; the san pham doc qua DanhMucWeb::sanPham.
 *
 * Cac so thap phan va id noi vao cau SQL deu la hang so cua ma hoac so doc tu co so du lieu;
 * gia tri khach gui len luon di qua tham so rang buoc.
 */
final class LocSanPham
{
    /** @var array<int, array{string, string}> id nhom hang => [duong dan cap 1, duong dan cap 2] */
    private array $nhomCuaId;

    /**
     * @param  array<string, list<string>>  $chon  khoa bo loc (con, gia, tt:slug, bh, sao, kho) => gia tri dang chon
     * @param  array<int, \stdClass>  $cuaHang  cua hang dang nhan don web, khoa la id
     * @param  array<string, list<string>>  $tenThuocTinh  slug => ten thuoc tinh co slug do
     */
    public function __construct(
        private readonly string $nhom = '',
        private readonly array $chon = [],
        private readonly string $q = '',
        private readonly string $tu = '',
        private readonly string $den = '',
        private readonly float $viDo = 0,
        private readonly float $kinhDo = 0,
        private readonly array $cuaHang = [],
        private readonly array $tenThuocTinh = [],
    ) {
        $this->nhomCuaId = DanhMucWeb::nhomCuaId();
    }

    /**
     * Ma san pham theo thu tu sap xep, toi da $gioiHan cai.
     *
     * @return list<int>
     */
    public function id(string $sap, int $gioiHan): array
    {
        $q = $this->truyVan();

        match ($sap) {
            'gia-tang' => $q->orderBy('gia_sp.gia'),
            'gia-giam' => $q->orderByDesc('gia_sp.gia'),
            'moi' => $q->orderByDesc('san_pham.dang_luc'),
            'sao' => $this->kemDanhGia($q)->orderByRaw('coalesce(sp_sao.sao, 0) desc, coalesce(sp_sao.so_dg, 0) desc'),
            'ban' => $this->sapBanChay($q),
            // Trang chu: gan truoc, bang nhau thi ban chay truoc.
            'gan-ban' => $this->sapBanChay($this->sapGan($q)),
            default => $this->sapGan($q),
        };

        return array_values($q->orderBy('san_pham.id')->limit($gioiHan)->pluck('san_pham.id')->map(fn ($id) => (int) $id)->all());
    }

    public function tong(): int
    {
        return $this->truyVan()->count();
    }

    /**
     * So san pham cua tung gia tri trong mot bo loc, bo qua chinh bo loc do.
     *
     * @return array<array-key, int>
     */
    public function dem(string $khoa): array
    {
        $q = $this->truyVan($khoa);

        if ($khoa === 'kho') {
            $giao = $this->conHangTai(clone $q, $this->idCuaHangTrong('giao'))->count();
            $gan = $this->conHangTai(clone $q, $this->idCuaHangTrong('gan'))->count();

            return array_filter(['giao' => $giao, 'gan' => $gan]);
        }

        if ($khoa === 'sao') {
            $dong = $this->kemDanhGia($q)->selectRaw('sum(case when sp_sao.sao >= 4.5 then 1 else 0 end) as tren_45, sum(case when sp_sao.sao >= 4 then 1 else 0 end) as tren_4')->first();

            return array_filter(['4.5' => (int) ($dong->tren_45 ?? 0), '4' => (int) ($dong->tren_4 ?? 0)]);
        }

        if (str_starts_with($khoa, 'tt:')) {
            return $this->demThuocTinh($q, substr($khoa, 3));
        }

        $cot = match ($khoa) {
            'con' => 'san_pham.nhom_hang_id',
            'gia' => $this->cotMucGia(),
            default => 'san_pham.so_thang_bao_hanh',
        };
        // @phpstan-ignore argument.type (chi noi hang so cua ma va so tu co so du lieu)
        $dong = $q->selectRaw("$cot as g, count(*) as so")->groupBy('g')->pluck('so', 'g');

        $dem = [];
        foreach ($dong as $g => $so) {
            $g = $khoa === 'con' ? ($this->nhomCuaId[$g][1] ?? '') : (string) $g;
            $dem[$g] = ($dem[$g] ?? 0) + (int) $so;
        }

        return $dem;
    }

    /**
     * So san pham dang ban theo tung nhom cap 1 va cap 2, khong tinh bo loc nao.
     *
     * @return array{tong: int, nhom: array<string, int>}
     */
    public static function demNhom(): array
    {
        $loc = new self;
        $tong = 0;
        $nhom = [];

        foreach ($loc->goc()->selectRaw('san_pham.nhom_hang_id as g, count(*) as so')->groupBy('g')->get() as $dong) {
            $tong += (int) $dong->so;
            foreach (array_filter($loc->nhomCuaId[$dong->g] ?? []) as $duongDan) {
                $nhom[$duongDan] = ($nhom[$duongDan] ?? 0) + (int) $dong->so;
            }
        }

        return ['tong' => $tong, 'nhom' => $nhom];
    }

    /**
     * Cac gia tri thuoc tinh (khi dang xem mot nhom) va so thang bao hanh co trong nhom.
     *
     * @return array{tt: array<string, list<string>>, bh: list<int>}
     */
    public static function luaChon(string $nhom): array
    {
        $loc = new self(nhom: $nhom);
        $tt = [];

        if ($nhom !== '') {
            // Chi gia tri cua bien the co gia o nuoc dang chon.
            $dong = GiaBanTheoNuoc::noi($loc->truyVan()
                ->join('bien_the', fn (JoinClause $j) => $j->on('bien_the.san_pham_id', '=', 'san_pham.id')->where('bien_the.dang_hoat_dong', true)), NuocWeb::id())
                ->selectRaw('san_pham.ten_thuoc_tinh_1 as t1, bien_the.thuoc_tinh_1 as g1, san_pham.ten_thuoc_tinh_2 as t2, bien_the.thuoc_tinh_2 as g2, min(san_pham.id) as sp, min(bien_the.id) as bt')
                ->groupBy('t1', 'g1', 't2', 'g2')
                ->orderBy('sp')->orderBy('bt')
                ->get();

            foreach ($dong as $d) {
                foreach ([[$d->t1, $d->g1], [$d->t2, $d->g2]] as [$ten, $giaTri]) {
                    if ($ten !== null && $giaTri !== null && $giaTri !== '') {
                        $tt[(string) $ten][(string) $giaTri] = (string) $giaTri;
                    }
                }
            }
        }

        $bh = $loc->truyVan()->distinct()->orderBy('san_pham.so_thang_bao_hanh')->pluck('san_pham.so_thang_bao_hanh');

        return ['tt' => array_map(array_values(...), $tt), 'bh' => array_values($bh->map(fn ($t) => (int) $t)->all())];
    }

    /** San pham dang ban co it nhat mot bien the dang ban, kem gia thap nhat. */
    public function goc(): Builder
    {
        $gia = GiaBanTheoNuoc::noi(DB::table('bien_the'), NuocWeb::id())->where('dang_hoat_dong', true)->groupBy('san_pham_id')->selectRaw('san_pham_id, min(gia_ban) as gia');

        return DanhMucWeb::sanPhamDangBan()->joinSub($gia, 'gia_sp', 'gia_sp.san_pham_id', '=', 'san_pham.id');
    }

    /** Goc da ap moi bo loc dang chon, tru bo loc $boQua. */
    private function truyVan(?string $boQua = null): Builder
    {
        $q = $this->goc();

        if ($this->nhom !== '') {
            $q->whereIn('san_pham.nhom_hang_id', $this->idNhom(0, [$this->nhom]));
        }
        if ($this->q !== '') {
            $q->whereIn('san_pham.id', DanhMucWeb::tim($this->q));
        }
        if ($this->tu !== '') {
            $q->where('gia_sp.gia', '>=', (int) $this->tu);
        }
        if ($this->den !== '') {
            $q->where('gia_sp.gia', '<=', (int) $this->den);
        }

        foreach ($this->chon as $khoa => $giaTri) {
            if ($khoa === $boQua || $giaTri === []) {
                continue;
            }
            if (str_starts_with($khoa, 'tt:')) {
                $this->locThuocTinh($q, substr($khoa, 3), $giaTri);

                continue;
            }
            match ($khoa) {
                'con' => $q->whereIn('san_pham.nhom_hang_id', $this->idNhom(1, $giaTri)),
                'gia' => $q->where(function (Builder $w) use ($giaTri): void {
                    foreach ($giaTri as $muc) {
                        [, $tu, $den] = DanhMucWeb::MUC_GIA[$muc];
                        $w->orWhere(fn (Builder $m) => $m->where('gia_sp.gia', '>=', $tu)->where('gia_sp.gia', '<', $den));
                    }
                }),
                'bh' => $q->whereIn('san_pham.so_thang_bao_hanh', array_map(intval(...), $giaTri)),
                // Noi thang so thuc: rang buoc tham so se thanh chuoi va so sanh sai tren SQLite.
                // @phpstan-ignore argument.type (chi noi hang so cua ma va so tu co so du lieu)
                'sao' => $this->kemDanhGia($q)->whereRaw('sp_sao.sao >= '.min(array_map(floatval(...), $giaTri))),
                // "Con trong 5 km" nam trong "giao duoc", nen chon ca hai la lay vong rong.
                'kho' => $this->conHangTai($q, $this->idCuaHangTrong(in_array('giao', $giaTri, true) ? 'giao' : 'gan')),
                default => null,
            };
        }

        return $q;
    }

    /** @param  list<string>  $giaTri  dang "slug:gia tri" */
    private function locThuocTinh(Builder $q, string $slug, array $giaTri): void
    {
        $ten = $this->tenThuocTinh[$slug] ?? [];
        $giaTri = array_map(fn (string $g): string => Str::after($g, $slug.':'), $giaTri);

        $q->whereExists(fn (Builder $s) => $s->from('bien_the as b')
            ->whereColumn('b.san_pham_id', 'san_pham.id')
            ->where('b.dang_hoat_dong', true)
            ->whereExists(fn (Builder $g) => $g->from('gia_ban_theo_nuoc')->whereColumn('gia_ban_theo_nuoc.bien_the_id', 'b.id')->where('gia_ban_theo_nuoc.quoc_gia_id', NuocWeb::id()))
            ->where(fn (Builder $w) => $w
                ->where(fn (Builder $m) => $m->whereIn('san_pham.ten_thuoc_tinh_1', $ten)->whereIn('b.thuoc_tinh_1', $giaTri))
                ->orWhere(fn (Builder $m) => $m->whereIn('san_pham.ten_thuoc_tinh_2', $ten)->whereIn('b.thuoc_tinh_2', $giaTri))));
    }

    /** @return array<string, int> */
    private function demThuocTinh(Builder $q, string $slug): array
    {
        $ten = $this->tenThuocTinh[$slug] ?? [];
        $dem = [];

        foreach ([1, 2] as $so) {
            $dong = GiaBanTheoNuoc::noi((clone $q)
                ->join('bien_the', fn (JoinClause $j) => $j->on('bien_the.san_pham_id', '=', 'san_pham.id')->where('bien_the.dang_hoat_dong', true)), NuocWeb::id())
                ->whereIn("san_pham.ten_thuoc_tinh_$so", $ten)
                ->whereNotNull("bien_the.thuoc_tinh_$so")
                ->selectRaw("bien_the.thuoc_tinh_$so as g, count(distinct san_pham.id) as so")
                ->groupBy('g')
                ->pluck('so', 'g');

            foreach ($dong as $g => $soLuong) {
                $dem["$slug:$g"] = ($dem["$slug:$g"] ?? 0) + (int) $soLuong;
            }
        }

        return $dem;
    }

    private function kemDanhGia(Builder $q): Builder
    {
        if (collect($q->joins)->contains(fn (JoinClause $j): bool => str_contains((string) DB::getQueryGrammar()->getValue($j->table), 'sp_sao'))) {
            return $q;
        }

        $sao = DB::table('danh_gia')->where('trang_thai', 'da_duyet')->groupBy('san_pham_id')
            ->selectRaw('san_pham_id, round(avg(so_sao), 1) as sao, count(*) as so_dg');

        return $q->leftJoinSub($sao, 'sp_sao', 'sp_sao.san_pham_id', '=', 'san_pham.id');
    }

    /** @param  list<int>  $idCuaHang */
    private function conHangTai(Builder $q, array $idCuaHang): Builder
    {
        return $q->whereExists(fn (Builder $s) => GiuHang::conHang($s->from('ton_kho'), $idCuaHang)
            ->join('bien_the as b', 'b.id', '=', 'ton_kho.bien_the_id')
            ->whereColumn('b.san_pham_id', 'san_pham.id')
            ->where('b.dang_hoat_dong', true)
            ->whereIn('ton_kho.don_vi_id', $idCuaHang));
    }

    /**
     * @param  'giao'|'gan'  $vong
     * @return list<int>
     */
    private function idCuaHangTrong(string $vong): array
    {
        $banKinh = DanhMucWeb::banKinhGiao();

        return array_keys(array_filter($this->khoangCach(), fn (float $km): bool => $vong === 'gan' ? $km <= 5 : $km < $banKinh));
    }

    /** @return array<int, float> cua hang co toa do => km tu noi giao */
    private function khoangCach(): array
    {
        $km = [];
        foreach ($this->cuaHang as $id => $cuaHang) {
            $k = TienIch::kmGiua($this->viDo, $this->kinhDo, $cuaHang);
            if ($k !== null) {
                $km[$id] = $k;
            }
        }

        return $km;
    }

    /** Cua hang con hang gan nhat truoc; het hang hoac cua hang chua co toa do xep cuoi. */
    private function sapGan(Builder $q): Builder
    {
        $km = $this->khoangCach();
        if ($km === []) {
            return $q;
        }

        // Thu hang thay cho km: cua hang bang khoang cach thi bang hang.
        $muc = array_values(array_unique($km));
        sort($muc);
        $khi = '';
        foreach ($km as $id => $k) {
            $khi .= ' when '.(int) $id.' then '.array_search($k, $muc, true);
        }

        $gan = GiuHang::conHang(DB::table('ton_kho'), array_keys($km))
            ->join('bien_the as b', 'b.id', '=', 'ton_kho.bien_the_id')
            ->where('b.dang_hoat_dong', true)
            ->whereIn('ton_kho.don_vi_id', array_keys($km))
            ->groupBy('b.san_pham_id')
            // @phpstan-ignore argument.type (chi noi hang so cua ma va so tu co so du lieu)
            ->selectRaw("b.san_pham_id, min(case ton_kho.don_vi_id$khi end) as hang");

        return $q->leftJoinSub($gan, 'gan_nhat', 'gan_nhat.san_pham_id', '=', 'san_pham.id')
            ->orderByRaw('case when gan_nhat.hang is null then 1 else 0 end, gan_nhat.hang');
    }

    // shortcut: noi so da ban vao CASE, cau SQL dai theo so san pham da ban; toi vai nghin thi luu san tong theo san pham.
    private function sapBanChay(Builder $q): Builder
    {
        $khi = '';
        foreach (DanhMucWeb::daBan() as $id => $so) {
            $khi .= ' when '.(int) $id.' then '.(int) $so;
        }

        // @phpstan-ignore argument.type (chi noi hang so cua ma va so tu co so du lieu)
        return $khi === '' ? $q : $q->orderByRaw("case san_pham.id$khi else 0 end desc");
    }

    private function cotMucGia(): string
    {
        $khi = '';
        foreach (DanhMucWeb::MUC_GIA as $muc => [,, $den]) {
            if ($den !== PHP_INT_MAX) {
                $khi .= " when gia_sp.gia < $den then '$muc'";
            }
        }

        return "case$khi else 'tren-30' end";
    }

    /**
     * @param  0|1  $cap
     * @param  list<string>  $duongDan
     * @return list<int>
     */
    private function idNhom(int $cap, array $duongDan): array
    {
        return array_keys(array_filter($this->nhomCuaId, fn (array $n): bool => in_array($n[$cap], $duongDan, true)));
    }
}
