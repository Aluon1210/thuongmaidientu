<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Models\Anh;
use App\Models\GiaBanTheoNuoc;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\TienIch;
use App\Support\MoTaSanPham;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Doc danh muc cho trang cua hang cong khai (thiet ke: trang-cua-hang-du-lieu-that).
 * Chi doc; khong dua gia von, so luong ton hay thong tin nguoi dung ra ngoai.
 * Loc, sap xep, phan trang o LocSanPham; o day chi doc chi tiet cac san pham dang hien.
 */
final class DanhMucWeb
{
    /** Dem song lau nhat tung nay giay, ke ca khi khong co gi bao doi. */
    private const SONG_DEM = 600;

    /** Muc gia => [nhan, tu (gom), den (khong gom)]. */
    public const MUC_GIA = [
        'duoi-1' => ['Dưới 1 triệu', 0, 1_000_000],
        '1-5' => ['Từ 1 đến 5 triệu', 1_000_000, 5_000_000],
        '5-10' => ['Từ 5 đến 10 triệu', 5_000_000, 10_000_000],
        '10-20' => ['Từ 10 đến 20 triệu', 10_000_000, 20_000_000],
        '20-30' => ['Từ 20 đến 30 triệu', 20_000_000, 30_000_000],
        'tren-30' => ['Trên 30 triệu', 30_000_000, PHP_INT_MAX],
    ];

    /** Duong dan nhom cap 1 => [bieu tuong, nhan cua nhom con]. */
    private const MENU = [
        'dien-thoai' => ['i-dien-thoai', 'Hãng'],
        'laptop' => ['i-laptop', 'Hãng'],
        'may-tinh-bang' => ['i-may-tinh-bang', 'Dòng máy'],
        'dong-ho' => ['i-dong-ho', 'Hãng'],
        'am-thanh' => ['i-tai-nghe', 'Loại'],
        'phu-kien' => ['i-phu-kien', 'Loại'],
    ];

    /** Duong dan nhom => [hinh ve, "nen than man phu"]. Nhom cap 2 khai rieng thi uu tien. */
    private const HINH = [
        'dien-thoai' => ['sp-dien-thoai', '#eceff3 #2b2f36 #8aa0b8 #000'],
        'laptop' => ['sp-laptop', '#ecedef #9aa1ab #263450 #cfd2d7'],
        'may-tinh-bang' => ['sp-may-tinh-bang', '#eef1f6 #9aa6bc #dbe4f4 #000'],
        'dong-ho' => ['sp-dong-ho', '#e9ecef #2a2d33 #111318 #d7c8b3'],
        'am-thanh' => ['sp-tai-nghe', '#e9e7e3 #3b3a38 #000 #8d8a84'],
        'loa' => ['sp-loa', '#f2e7e6 #b4302a #000 #e9a29c'],
        'phu-kien' => ['sp-sac', '#e8eef0 #dfe3e8 #7cc4d9 #c9ced2'],
        'pin-du-phong' => ['sp-pin', '#e9edf0 #2b3038 #7cc4d9 #5b6370'],
        'op-lung' => ['sp-dien-thoai', '#eef1f4 #d9dde3 #eef1f5 #000'],
    ];

    /**
     * Menu hai cap, chi gom nhom co duong dan.
     *
     * @param  Collection<int, \stdClass>|null  $dong
     * @return array<string, array{ten: string, bieu_tuong: string, nhan_con: string, con: array<string, string>}>
     */
    public static function nhom(?Collection $dong = null): array
    {
        $dong ??= self::dongNhom();
        $menu = [];

        foreach ($dong->whereNull('nhom_cha_id')->whereNotNull('duong_dan') as $goc) {
            [$bieuTuong, $nhanCon] = self::MENU[$goc->duong_dan] ?? ['i-phu-kien', 'Loại'];
            $menu[$goc->duong_dan] = [
                'ten' => $goc->ten,
                'bieu_tuong' => $bieuTuong,
                'nhan_con' => $nhanCon,
                'con' => $dong->where('nhom_cha_id', $goc->id)->whereNotNull('duong_dan')->pluck('ten', 'duong_dan')->all(),
            ];
        }

        return $menu;
    }

    /**
     * Menu va cua hang dang nhan don web o nuoc khach dang chon. Hai truy van nho nen khong dem.
     *
     * @return array{nhom: array<string, array<string, mixed>>, cuaHang: array<int, \stdClass>}
     */
    public static function khung(): array
    {
        $cuaHang = OrgUnit::query()->nhanDonWeb()->where('quoc_gia_id', NuocWeb::id())->toBase()
            ->get(['id', 'code', 'name', 'address', 'phone', 'latitude', 'longitude'])
            ->keyBy('id')
            ->all();

        return ['nhom' => self::nhom(), 'cuaHang' => $cuaHang];
    }

    /**
     * The san pham dung theo thu tu id dua vao, bo id khong con dang ban. Gia va con hang luon doc truc tiep.
     *
     * @param  list<int>  $id
     * @param  array<int, \stdClass>  $cuaHang
     * @return list<array<string, mixed>>
     */
    public static function sanPham(array $id, array $cuaHang): array
    {
        if ($id === []) {
            return [];
        }
        $nhomTheoId = self::dongNhom()->keyBy('id')->all();

        $bienThe = GiaBanTheoNuoc::noi(DB::table('bien_the'), NuocWeb::id())
            ->where('dang_hoat_dong', true)
            ->whereIn('san_pham_id', $id)
            ->orderBy('bien_the.id')
            ->get(['san_pham_id', 'thuoc_tinh_1', 'thuoc_tinh_2', 'gia_ban'])
            ->groupBy('san_pham_id');

        $conHang = GiuHang::conHang(DB::table('ton_kho'), array_keys($cuaHang))
            ->join('bien_the', 'bien_the.id', '=', 'ton_kho.bien_the_id')
            ->where('bien_the.dang_hoat_dong', true)
            ->whereIn('bien_the.san_pham_id', $id)
            ->whereIn('ton_kho.don_vi_id', array_keys($cuaHang))
            ->distinct()
            ->get(['bien_the.san_pham_id', 'ton_kho.don_vi_id'])
            ->groupBy('san_pham_id');

        $danhGia = DB::table('danh_gia')
            ->where('trang_thai', 'da_duyet')
            ->whereIn('san_pham_id', $id)
            ->groupBy('san_pham_id')
            ->selectRaw('san_pham_id, avg(so_sao) as sao, count(*) as so')
            ->get()
            ->keyBy('san_pham_id');

        $daBan = self::daBan();

        $dong = self::sanPhamDangBan()
            ->whereIn('id', $id)
            ->get(['id', 'nhom_hang_id', 'ten', 'duong_dan', 'ten_thuoc_tinh_1', 'ten_thuoc_tinh_2', 'so_thang_bao_hanh', 'dang_luc', 'anh_dai_dien_id'])
            ->keyBy('id');

        $anhDaiDien = Anh::query()
            ->with('media')
            ->whereIn('id', $dong->pluck('anh_dai_dien_id')->filter())
            ->get()
            ->keyBy('id');

        $sanPham = [];
        foreach ($id as $ma) {
            $sp = $dong->get($ma);
            if ($sp === null) {
                continue;
            }
            $cacBienThe = $bienThe->get($sp->id);
            if ($cacBienThe === null) {
                continue;
            }

            $chuoi = self::chuoiNhom($sp->nhom_hang_id, $nhomTheoId);
            $cha = isset($chuoi[0]) ? (string) $chuoi[0]->duong_dan : '';
            $con = isset($chuoi[1]) ? (string) $chuoi[1]->duong_dan : '';
            [$hinh, $mau] = self::HINH[$con] ?? self::HINH[$cha] ?? self::HINH['phu-kien'];

            $thuocTinh = [];
            foreach ([1, 2] as $so) {
                $ten = $sp->{"ten_thuoc_tinh_$so"};
                $giaTri = $cacBienThe->pluck("thuoc_tinh_$so")->filter()->unique()->values()->all();
                if ($ten !== null && $giaTri !== []) {
                    $thuocTinh[$ten] = $giaTri;
                }
            }

            $anh = $anhDaiDien->get($sp->anh_dai_dien_id ?? 0);
            $urlAnh = $anh?->getFirstMediaUrl('tep', 'thu_nho');

            $sanPham[] = [
                'ma' => $sp->duong_dan,
                'ten' => $sp->ten,
                'cha' => $cha,
                'nhom' => $con,
                'hinh' => $hinh,
                'mau' => explode(' ', $mau),
                // null thi the san pham dung hinh ve theo nhom.
                'anh' => $urlAnh ? ['url' => $urlAnh, 'mo_ta' => $anh->van_ban_thay_the ?: $sp->ten] : null,
                'gia' => (int) $cacBienThe->min('gia_ban'),
                'bh' => (int) $sp->so_thang_bao_hanh,
                'sao' => round((float) ($danhGia->get($sp->id)->sao ?? 0), 1),
                'dg' => (int) ($danhGia->get($sp->id)->so ?? 0),
                'ban' => (int) ($daBan[$sp->id] ?? 0),
                'ra' => (string) $sp->dang_luc,
                'tt' => $thuocTinh,
                'kho' => $conHang->get($sp->id)?->pluck('don_vi_id')->all() ?? [],
            ];
        }

        return $sanPham;
    }

    /**
     * Anh thu nho cua phien ban, khong co thi anh dai dien cua san pham.
     *
     * @param  list<int>  $idBienThe
     * @return array<int, string|null>
     */
    public static function anhBienThe(array $idBienThe): array
    {
        $ma = DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')->whereIn('bien_the.id', $idBienThe)
            ->selectRaw('bien_the.id, coalesce(bien_the.anh_id, san_pham.anh_dai_dien_id) as anh')->pluck('anh', 'id');
        $anh = Anh::query()->with('media')->whereIn('id', $ma->filter())->get()->keyBy('id');

        return $ma->map(fn ($id): ?string => $anh->get((int) $id)?->getFirstMediaUrl('tep', 'thu_nho') ?: null)->all();
    }

    /**
     * So luong da ban theo san pham. Don tra hang la don am, nen tong da tru hang tra.
     * shortcut: cham toi 10 phut va van cong moi don; toi hang trieu dong thi luu san tong theo san pham.
     *
     * @return array<int, int>
     */
    public static function daBan(): array
    {
        return Cache::remember('da-ban-theo-san-pham:'.DB::getDatabaseName(), self::SONG_DEM, function (): array {
            // Gom theo bien the truoc va tru don chua xong (it hon don hoan thanh nhieu): nhanh gap 3 lan noi thang (VH-06).
            $theoBienThe = DB::table('chi_tiet_don_hang')
                ->whereNotIn('don_hang_id', DB::table('don_hang')->where('trang_thai', '!=', 'hoan_thanh')->select('id'))
                ->groupBy('bien_the_id')
                ->selectRaw('bien_the_id, sum(so_luong) as so');

            return DB::table('bien_the')
                ->joinSub($theoBienThe, 'ban', 'ban.bien_the_id', '=', 'bien_the.id')
                ->groupBy('bien_the.san_pham_id')
                ->selectRaw('bien_the.san_pham_id, sum(ban.so) as so')
                ->pluck('so', 'san_pham_id')
                ->map(fn ($so) => (int) $so)
                ->all();
        });
    }

    /**
     * Ma san pham co ten hoac ten nhom chua moi tu cua cau tim, khong phan biet dau.
     *
     * @return list<int>
     */
    public static function tim(string $cau): array
    {
        $chiMuc = self::nho('chi-muc-tim', function (): array {
            $nhomTheoId = self::dongNhom()->keyBy('id')->all();

            return self::sanPhamDangBan()->get(['id', 'ten', 'nhom_hang_id'])
                ->mapWithKeys(fn (\stdClass $sp) => [$sp->id => TienIch::khongDau($sp->ten.' '.implode(' ', array_column(self::chuoiNhom($sp->nhom_hang_id, $nhomTheoId), 'ten')))])
                ->all();
        });
        $tu = preg_split('/\s+/', TienIch::khongDau($cau), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_keys(array_filter($chiMuc, fn (string $chuoi): bool => array_all($tu, fn (string $t): bool => str_contains($chuoi, $t))));
    }

    /**
     * Duong dan nhom cap 1 va cap 2 cua tung nhom hang; rong khi khong co.
     *
     * @return array<int, array{string, string}>
     */
    public static function nhomCuaId(): array
    {
        $nhomTheoId = self::dongNhom()->keyBy('id')->all();

        return array_map(function (\stdClass $nhom) use ($nhomTheoId): array {
            $chuoi = self::chuoiNhom($nhom->id, $nhomTheoId);

            return [(string) ($chuoi[0]->duong_dan ?? ''), (string) ($chuoi[1]->duong_dan ?? '')];
        }, $nhomTheoId);
    }

    /**
     * Ten nhom cap 1 va hinh ve thay anh cua tung nhom hang, cho noi hien mon da mua: san pham do co the da ngung ban.
     * Khoa 0 la mon khong thuoc nhom nao.
     *
     * @return array<int, array{ten: string, hinh: string, mau: list<string>}>
     */
    public static function nhomCuaMon(): array
    {
        $nhomTheoId = self::dongNhom()->keyBy('id')->all();
        $doc = function (?int $id) use ($nhomTheoId): array {
            $chuoi = self::chuoiNhom($id, $nhomTheoId);
            [$hinh, $mau] = self::HINH[$chuoi[1]->duong_dan ?? ''] ?? self::HINH[$chuoi[0]->duong_dan ?? ''] ?? self::HINH['phu-kien'];

            return ['ten' => (string) ($chuoi[0]->ten ?? ''), 'hinh' => $hinh, 'mau' => explode(' ', $mau)];
        };

        return [0 => $doc(null)] + array_map(fn (\stdClass $nhom): array => $doc((int) $nhom->id), $nhomTheoId);
    }

    /**
     * Gia tri dem trong bo nho tam, het hieu luc khi xoaDem() duoc goi. Chi luu mang, so va chuoi.
     * Khoa kem thu muc ma va co so du lieu vi cac thu muc lam viec dung chung Redis.
     *
     * @template T
     *
     * @param  Closure(): T  $tinh
     * @return T
     */
    public static function nho(string $ten, Closure $tinh): mixed
    {
        $csdl = DB::getDatabaseName();
        // Kem ban kinh va ngay: doi cai dat hay sang ngay cua hang mo thi dem lai ngay. Kem nuoc: gia, cua hang moi nuoc mot khac.
        $phienBan = Cache::get('danh-muc:phien-ban:'.$csdl, '0').':'.self::banKinhGiao().':'.now('Asia/Ho_Chi_Minh')->toDateString().':'.NuocWeb::ma();

        return Cache::remember('danh-muc:'.md5(base_path().$csdl).":$phienBan:$ten", self::hanDem(...), $tinh);
    }

    /** Goi sau moi thay doi san pham, gia, ton, nhom hang hay cua hang. */
    public static function xoaDem(): void
    {
        // Sau khi giao dich ghi xong, khong thi yeu cau khac dem lai so cu duoi phien ban moi.
        DB::afterCommit(fn () => Cache::forever('danh-muc:phien-ban:'.DB::getDatabaseName(), Str::random(8)));
    }

    /** Hen gio dang khong ghi gi luc den gio, nen dem khong duoc song qua luc do. */
    private static function hanDem(): DateTimeInterface
    {
        $han = now()->addSeconds(self::SONG_DEM);
        $hen = DB::table('san_pham')->where('trang_thai', 'da_dang')->where('dang_hoat_dong', true)->where('dang_luc', '>', now())->min('dang_luc');

        return $hen === null ? $han : $han->min(Carbon::parse($hen));
    }

    /**
     * Chuoi nhom tu goc xuong; dung in_array de du lieu vong tron khong lap mai.
     *
     * @param  array<int, \stdClass>  $nhomTheoId
     * @return list<\stdClass>
     */
    private static function chuoiNhom(?int $id, array $nhomTheoId): array
    {
        $chuoi = [];
        for (; $id !== null && isset($nhomTheoId[$id]) && ! in_array($nhomTheoId[$id], $chuoi, true); $id = $nhomTheoId[$id]->nhom_cha_id) {
            array_unshift($chuoi, $nhomTheoId[$id]);
        }

        return $chuoi;
    }

    /**
     * Phan rieng cua trang chi tiet, moTa la HTML da loc; null khi san pham khong dang ban. Khong doc gia von, so luong ton, email.
     *
     * @param  list<int>  $idCuaHang
     * @return array{ten: string, moTa: string, seo: array{tieuDe: string|null, moTa: string|null}, tenThuocTinh: list<string>, bienThe: list<array{id: int, ten: string, tt: list<string|null>, gia: int, anhId: int|null, kho: list<int>}>, anh: array<int, array{url: string, nho: string, moTa: string}>, anhDaiDienId: int|null, danhGia: Collection<int, \stdClass>, soSao: array<int, int>}|null
     */
    public static function chiTiet(string $duongDan, array $idCuaHang): ?array
    {
        $sp = self::sanPhamDangBan()->where('duong_dan', $duongDan)->first(['id', 'ten', 'mo_ta', 'anh_dai_dien_id', 'ten_thuoc_tinh_1', 'ten_thuoc_tinh_2']);
        if ($sp === null) {
            return null;
        }

        $bienThe = GiaBanTheoNuoc::noi(DB::table('bien_the'), NuocWeb::id())
            ->where('san_pham_id', $sp->id)->where('dang_hoat_dong', true)->orderBy('bien_the.id')
            ->get(['bien_the.id', 'thuoc_tinh_1', 'thuoc_tinh_2', 'gia_ban', 'anh_id']);
        if ($bienThe->isEmpty()) {
            return null;
        }

        $seo = DB::table('seo')->where('model_type', (new SanPham)->getMorphClass())->where('model_id', $sp->id)->first(['title', 'description']);

        $kho = GiuHang::conHang(DB::table('ton_kho'), $idCuaHang)
            ->whereIn('ton_kho.bien_the_id', $bienThe->pluck('id'))
            ->whereIn('ton_kho.don_vi_id', $idCuaHang)
            ->get(['ton_kho.bien_the_id', 'ton_kho.don_vi_id'])
            ->groupBy('bien_the_id');

        $idAnh = collect([$sp->anh_dai_dien_id])
            ->concat(DB::table('san_pham_anh')->where('san_pham_id', $sp->id)->orderBy('thu_tu')->pluck('anh_id'))
            ->concat($bienThe->pluck('anh_id'))
            ->filter()
            ->unique();
        $anhTheoId = Anh::query()->with('media')->whereIn('id', $idAnh)->get()->keyBy('id');

        $anh = [];
        foreach ($idAnh as $id) {
            $tep = $anhTheoId->get($id);
            $url = $tep?->getFirstMediaUrl('tep');
            if ($url) {
                $anh[(int) $id] = ['url' => $url, 'nho' => $tep->getFirstMediaUrl('tep', 'thu_nho') ?: $url, 'moTa' => $tep->van_ban_thay_the ?: $sp->ten];
            }
        }

        return [
            'moTa' => MoTaSanPham::hien($sp->mo_ta),
            'seo' => ['tieuDe' => $seo?->title, 'moTa' => $seo?->description],
            'ten' => $sp->ten,
            'tenThuocTinh' => [$sp->ten_thuoc_tinh_1 ?: 'Phiên bản', $sp->ten_thuoc_tinh_2 ?: 'Tùy chọn'],
            'bienThe' => array_values($bienThe->map(fn (\stdClass $b, int $i) => [
                'id' => (int) $b->id,
                'ten' => implode(' / ', array_filter([$b->thuoc_tinh_1, $b->thuoc_tinh_2])) ?: $sp->ten,
                // Bien the khong ghi thuoc tinh nao van phai chon duoc.
                'tt' => [$b->thuoc_tinh_1 ?: ($b->thuoc_tinh_2 ? null : 'Loại '.($i + 1)), $b->thuoc_tinh_2 ?: null],
                'gia' => (int) $b->gia_ban,
                'anhId' => $b->anh_id === null ? null : (int) $b->anh_id,
                'kho' => array_values($kho->get($b->id, collect())->map(fn (\stdClass $d) => (int) $d->don_vi_id)->all()),
            ])->all()),
            'anh' => $anh,
            'anhDaiDienId' => $sp->anh_dai_dien_id === null ? null : (int) $sp->anh_dai_dien_id,
            'danhGia' => DB::table('danh_gia')->where('san_pham_id', $sp->id)->where('trang_thai', 'da_duyet')
                ->orderByDesc('created_at')->limit(20)->get(['ho_ten', 'so_sao', 'noi_dung', 'tra_loi', 'created_at']),
            // Dem tren moi danh gia da duyet, khong chi 20 cai hien ra.
            'soSao' => DB::table('danh_gia')->where('san_pham_id', $sp->id)->where('trang_thai', 'da_duyet')
                ->groupBy('so_sao')->selectRaw('so_sao, count(*) as so')->pluck('so', 'so_sao')->map(fn ($so) => (int) $so)->all(),
        ];
    }

    /** San pham duoc hien va ban tren trang web. */
    public static function sanPhamDangBan(): Builder
    {
        return DB::table('san_pham')
            ->where('san_pham.trang_thai', 'da_dang')
            ->where('san_pham.dang_luc', '<=', now())
            ->where('san_pham.dang_hoat_dong', true);
    }

    /**
     * Bien the khach dat duoc o nuoc dang chon, kem thong tin san pham can de hien va ghi don.
     * $giuChuaCoGia: giu ca bien the chua ban o nuoc nay (gia_ban null), de gio hang danh dau thay vi bo.
     */
    public static function bienTheDangBan(bool $giuChuaCoGia = false): Builder
    {
        return GiaBanTheoNuoc::noi(self::sanPhamDangBan()->join('bien_the', 'bien_the.san_pham_id', '=', 'san_pham.id'), NuocWeb::id(), $giuChuaCoGia)
            ->where('bien_the.dang_hoat_dong', true)
            ->select(['bien_the.id', 'gia_ban_theo_nuoc.gia_ban', 'bien_the.thuoc_tinh_1', 'bien_the.thuoc_tinh_2', 'san_pham.ten', 'san_pham.duong_dan', 'san_pham.so_thang_bao_hanh', 'san_pham.thue_suat']);
    }

    /**
     * Cua hang con hang gan noi giao nhat; null khi het o moi cua hang.
     *
     * @param  list<int>  $idConHang
     * @param  array<int, \stdClass>  $cuaHang
     * @return array{ma: string, ten: string, km: float|null}|null
     */
    public static function ganNhat(float $viDo, float $kinhDo, array $idConHang, array $cuaHang): ?array
    {
        $tot = null;
        foreach ($idConHang as $id) {
            $km = TienIch::kmGiua($viDo, $kinhDo, $cuaHang[$id]);
            // Cua hang chua co toa do chi duoc chon khi khong con cua hang nao co toa do.
            if ($tot === null || ($km ?? INF) < ($tot['km'] ?? INF)) {
                $tot = ['ma' => $cuaHang[$id]->code, 'ten' => $cuaHang[$id]->name, 'km' => $km];
            }
        }

        return $tot;
    }

    /** Cua hang cach noi giao tu chung nay km tro len thi khong giao (chinh trong Cai dat). */
    public static function banKinhGiao(): int
    {
        return app(BusinessSettings::class)->ban_kinh_giao_km;
    }

    /** @param  array{km: float|null}|null  $gan */
    public static function giaoDuoc(?array $gan): bool
    {
        return isset($gan['km']) && $gan['km'] < self::banKinhGiao();
    }

    public static function mucGia(int $gia): string
    {
        foreach (self::MUC_GIA as $id => [, $tu, $den]) {
            if ($gia >= $tu && $gia < $den) {
                return $id;
            }
        }

        return 'tren-30';
    }

    /**
     * @return Collection<int, \stdClass>
     */
    private static function dongNhom(): Collection
    {
        return DB::table('nhom_hang')->orderBy('id')->get(['id', 'nhom_cha_id', 'ten', 'duong_dan']);
    }
}
