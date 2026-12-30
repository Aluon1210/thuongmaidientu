<?php

namespace App\Modules\BaoCao\Support;

use App\Modules\BaoCao\Models\ChiTieuThang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Cach tinh dung chung cho bang tong quan va xep hang cua hang, de hai noi khong lech so.
 * $loc la gia tri bo loc gui tu trinh duyet, chua duoc kiem tra: ky, tu, den, don_vi_id.
 */
final class BaoCaoBanHang
{
    public const QUYEN_TONG_QUAN = 'View:TongQuan';

    public const QUYEN_DOANH_SO_THEO_NGUOI_BAN = 'View:DoanhSoTheoNguoiBan';

    public const QUYEN_DAT_CHI_TIEU_THANG = 'Dat:ChiTieuThang';

    public const KY = ['tuan-nay' => 'Tuần này', 'tuan-truoc' => 'Tuần trước', 'thang-nay' => 'Tháng này', 'thang-truoc' => 'Tháng trước', 'khac' => 'Khoảng ngày'];

    private const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * Don vi duoc tinh so: pham vi cua nguoi xem, giao voi don vi da chon. Chon ngoai pham vi thi rong.
     *
     * @param  array<string, mixed>  $loc
     * @return EloquentBuilder<OrgUnit>
     */
    public static function phamVi(User $user, array $loc): EloquentBuilder
    {
        $phamVi = PhamViTien::loc(OrgUnit::queryVisibleTo($user), $user, 'org_units.id');
        $chon = $loc['don_vi_id'] ?? null;

        if (blank($chon)) {
            return $phamVi;
        }

        $donVi = is_numeric($chon) ? OrgUnit::query()->whereKey((int) $chon)->first() : null;

        return $donVi === null
            ? $phamVi->whereRaw('1 = 0')
            : $phamVi->whereIn('org_units.id', OrgUnit::queryWithin($donVi)->select('org_units.id'));
    }

    /**
     * Don hoan thanh trong ky. Don tra hang la don am co don_goc_id: tinh vao tien, khong tinh vao so don.
     *
     * @param  array<string, mixed>  $loc
     */
    public static function donHoanThanh(array $loc): Builder
    {
        [$tu, $den] = self::khoangThoiGian($loc);

        return self::donHoanThanhTrongKhoang($tu, $den);
    }

    /** Don hoan thanh trong [$tu, $den) gio UTC; dung khi da co san khoang thoi gian (vd mot ngay, mot thang), khong qua $loc. */
    public static function donHoanThanhTrongKhoang(CarbonImmutable $tu, CarbonImmutable $den): Builder
    {
        return DB::table('don_hang')
            ->where('don_hang.trang_thai', 'hoan_thanh')
            ->where('don_hang.hoan_thanh_luc', '>=', $tu)
            ->where('don_hang.hoan_thanh_luc', '<', $den);
    }

    /**
     * So ban va tien hang (chua tru giam gia tren don) tung bien the; dong tra hang co so luong am nen
     * da tru hang tra. Dung cho bang hang ban chay va du tru nhap hang (KHO-16).
     *
     * @param  Builder  $donHoanThanh  tu donHoanThanh()/donHoanThanhTrongKhoang(), da loc pham vi; khong doi query goc
     * @return Builder cot bien_the_id, da_ban, tien_hang
     */
    public static function banTheoBienThe(Builder $donHoanThanh): Builder
    {
        return (clone $donHoanThanh)
            ->join('chi_tiet_don_hang', 'chi_tiet_don_hang.don_hang_id', '=', 'don_hang.id')
            ->groupBy('chi_tiet_don_hang.bien_the_id')
            ->selectRaw('chi_tiet_don_hang.bien_the_id, sum(chi_tiet_don_hang.so_luong) as da_ban, sum(chi_tiet_don_hang.so_luong * chi_tiet_don_hang.don_gia) as tien_hang');
    }

    /**
     * Gia tri ton hien tai cua cac don vi: theo gia von binh quan (0 neu khong kem) va theo gia ban hien tai cua bien the.
     *
     * @param  EloquentBuilder<OrgUnit>  $donVi  tu phamVi(), chi lay cot id
     * @return array{gia_von: int, gia_ban: int}
     */
    public static function giaTriTon(EloquentBuilder $donVi, bool $kemGiaVon = true): array
    {
        $tong = DB::table('ton_kho')
            // Gia ban theo nuoc cua noi dang giu hang; chua co gia thi phan gia ban tinh 0.
            ->join('org_units', 'org_units.id', '=', 'ton_kho.don_vi_id')
            ->leftJoin('gia_ban_theo_nuoc', fn (JoinClause $noi) => $noi->on('gia_ban_theo_nuoc.bien_the_id', '=', 'ton_kho.bien_the_id')
                ->on('gia_ban_theo_nuoc.quoc_gia_id', '=', 'org_units.quoc_gia_id'))
            ->whereIn('ton_kho.don_vi_id', $donVi)
            ->selectRaw(($kemGiaVon ? 'coalesce(sum(ton_kho.so_luong * ton_kho.gia_von_binh_quan), 0)' : '0').' as gia_von, coalesce(sum(ton_kho.so_luong * gia_ban_theo_nuoc.gia_ban), 0) as gia_ban')
            ->first();

        return ['gia_von' => (int) $tong->gia_von, 'gia_ban' => (int) $tong->gia_ban];
    }

    /**
     * Doanh so tung nguoi ban: tien thuc thu (da tru giam gia, tru diem) cua don tai quay da hoan
     * thanh trong $donHoanThanh (da loc pham vi don vi neu can, vd whereIn don_vi_id). Don tra (co
     * don_goc_id, tong_tien am) tru vao nguoi ban cua don GOC, khong phai nguoi xu ly tra hang, vao ky
     * cua luc khach tra (chuc nang doi tra chua co, kiem thu bang du lieu dung tay cho den khi co).
     *
     * Danh sach tra ve dung bang $nguoiBan duoc dua vao, chi noi trai so lieu gom duoc vao dung
     * nhung nguoi do (khong tu them ai). Muon gom ca nguoi da nghi hoac chuyen noi khac co don trong
     * ky, noi goi tu mo rong $nguoiBan truoc khi truyen vao day (xem DoanhSoNhanVien::truyVan).
     * Gom mot lan (group by) roi noi trai vao users, khong tinh lai cho tung dong.
     *
     * @param  Builder  $donHoanThanh  tu donHoanThanh()/donHoanThanhTrongKhoang(), chua loc kenh
     * @param  EloquentBuilder<User>  $nguoiBan
     * @return EloquentBuilder<User>
     */
    public static function theoNguoiBan(Builder $donHoanThanh, EloquentBuilder $nguoiBan): EloquentBuilder
    {
        // "nguoi_ban_id" la ten cot that o ca hai ve cua tu-join nen danh dong: group/chon lai bang
        // bieu thuc day du, khong dung lai ten cot tran de MariaDB khoi bao "ambiguous column".
        $coalesce = 'coalesce(don_goc.nguoi_ban_id, don_hang.nguoi_ban_id)';
        $gom = (clone $donHoanThanh)
            ->where('don_hang.kenh', 'tai_quay')
            ->leftJoin('don_hang as don_goc', 'don_goc.id', '=', 'don_hang.don_goc_id')
            ->whereRaw("{$coalesce} is not null")
            ->selectRaw("{$coalesce} as nguoi_ban_id")
            ->selectRaw('sum(case when don_hang.don_goc_id is null then 1 else 0 end) as so_don')
            ->selectRaw('coalesce(sum(don_hang.tong_tien), 0) as tien')
            ->groupBy(DB::raw($coalesce));

        return $nguoiBan
            ->leftJoinSub($gom, 'gom', 'gom.nguoi_ban_id', '=', 'users.id')
            ->select('users.*')
            ->selectRaw('coalesce(gom.so_don, 0) as so_don')
            ->selectRaw('coalesce(gom.tien, 0) as tien');
    }

    /**
     * Doanh thu da tru thue GTGT tung dong theo thue_suat luc ban (KCT, KKKNT la 0%); tien giam gia
     * va tien tru diem cua don chia theo ty le tien hang tung dong truoc khi tach thue (the BC-06).
     * Don tien_hang = 0 (bat thuong) thi dong cua don do khong dong gop, tranh chia cho 0.
     *
     * @param  Builder  $donHoanThanh  tu donHoanThanh(), da loc theo pham vi va ky; khong doi query goc
     */
    public static function doanhThuTruocThue(Builder $donHoanThanh): int
    {
        return (int) round((float) (clone $donHoanThanh)
            ->join('chi_tiet_don_hang', 'chi_tiet_don_hang.don_hang_id', '=', 'don_hang.id')
            ->selectRaw('coalesce(sum(
                (chi_tiet_don_hang.don_gia * chi_tiet_don_hang.so_luong
                    - (don_hang.tien_giam_gia + don_hang.tien_tru_diem)
                        * chi_tiet_don_hang.don_gia * chi_tiet_don_hang.so_luong
                        / nullif(don_hang.tien_hang, 0)
                )
                / (1 + (case when chi_tiet_don_hang.thue_suat in (\'KCT\', \'KKKNT\') then 0 else (chi_tiet_don_hang.thue_suat + 0) end) / 100.0)
            ), 0) as truoc_thue')
            ->value('truoc_thue'));
    }

    /**
     * Doanh thu tung ngay trong ky da chon va ky lien truoc cung so ngay, gio Viet Nam (moi 86400 giay
     * la sang ngay moi vi khong co gio tiet kiem anh sang); ngay khong co don la 0. Chan cuoi ky o het
     * hom nay nen ky chua het khong bi so voi mot ky du ngay, va khong ve cot cho ngay chua toi. Ky
     * "khac" de trong ngay dau thi bo cac ngay dau khong co don, tranh ve hang nghin cot rong (the BC-04,
     * sua theo rà soát cua CON TONG 25/12/2026).
     *
     * @param  EloquentBuilder<OrgUnit>  $donVi  tu phamVi(), chi lay cot id
     * @param  array<string, mixed>  $loc
     * @return array{list<string>, list<int>, list<int>} nhan ngay (d/m) ky nay, doanh thu ky nay, doanh thu ky truoc
     */
    public static function theoNgay(EloquentBuilder $donVi, array $loc): array
    {
        [$tu] = self::khoangThoiGian($loc);
        [$tuTruoc, $denTruoc] = self::khoangThoiGianTruoc($loc);
        $soNgay = intdiv($denTruoc->getTimestamp() - $tuTruoc->getTimestamp(), 86400);

        $gomKyNay = self::gomTheoNgay(self::donHoanThanh($loc)->whereIn('don_hang.don_vi_id', $donVi), $tu);
        $gomKyTruoc = self::gomTheoNgay(self::donHoanThanhKyTruoc($loc)->whereIn('don_hang.don_vi_id', $donVi), $tuTruoc);

        $batDau = ($loc['ky'] ?? 'thang-nay') === 'khac' && blank($loc['tu'] ?? null)
            ? ($gomKyNay === [] ? $soNgay : min(array_keys($gomKyNay)))
            : 0;

        $nhan = $soKyNay = $soKyTruoc = [];
        for ($i = $batDau; $i < $soNgay; $i++) {
            $nhan[] = $tu->addSeconds($i * 86400)->setTimezone(self::GIO)->format('d/m');
            $soKyNay[] = $gomKyNay[$i] ?? 0;
            $soKyTruoc[] = $gomKyTruoc[$i] ?? 0;
        }

        return [$nhan, $soKyNay, $soKyTruoc];
    }

    /**
     * Gom theo gio (UTC) o co so du lieu truoc (khong keo tung don ve PHP), roi quy moi gio ve so ngay
     * (86400 giay) ke tu $dauKy; gio Viet Nam khong doi theo mua nen ranh gioi ngay luon cach deu.
     *
     * @return array<int, int> so ngay ke tu dau ky => tong tien
     */
    private static function gomTheoNgay(Builder $donHoanThanh, CarbonImmutable $dauKy): array
    {
        $gom = [];
        foreach ((clone $donHoanThanh)
            ->selectRaw('substr(don_hang.hoan_thanh_luc, 1, 13) as gio, coalesce(sum(don_hang.tong_tien), 0) as tien')
            ->groupBy('gio')
            ->get() as $hang) {
            $gio = CarbonImmutable::createFromFormat('!Y-m-d H', (string) $hang->gio, 'UTC');
            $ngay = intdiv($gio->getTimestamp() - $dauKy->getTimestamp(), 86400);
            $gom[$ngay] = ($gom[$ngay] ?? 0) + (int) $hang->tien;
        }

        return $gom;
    }

    /**
     * Don hoan thanh trong ky lien truoc, cung so ngay voi ky da chon o $loc (chan cuoi ky o het hom
     * nay, khong tinh ngay chua toi). Dung de tinh % so ky truoc va ve duong ky truoc tren bieu do.
     *
     * @param  array<string, mixed>  $loc
     */
    public static function donHoanThanhKyTruoc(array $loc): Builder
    {
        [$tu, $den] = self::khoangThoiGianTruoc($loc);

        return DB::table('don_hang')
            ->where('don_hang.trang_thai', 'hoan_thanh')
            ->where('don_hang.hoan_thanh_luc', '>=', $tu)
            ->where('don_hang.hoan_thanh_luc', '<', $den);
    }

    /**
     * Ky lien truoc, cung so ngay voi ky da chon o $loc, tinh tu cuoi ky hieu dung (het hom nay neu ky
     * con dang chay, de khong so mot ky chua het voi mot ky du ngay).
     *
     * @param  array<string, mixed>  $loc
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private static function khoangThoiGianTruoc(array $loc): array
    {
        [$tu, $den] = self::khoangThoiGian($loc);
        $giay = self::denHieuDung($den)->getTimestamp() - $tu->getTimestamp();

        return [$tu->subSeconds($giay), $tu];
    }

    /** Chan $den o het hom nay (gio VN) neu ky con dang chay (vd thang nay), de khong tinh ngay chua toi. */
    private static function denHieuDung(CarbonImmutable $den): CarbonImmutable
    {
        $hetHomNay = CarbonImmutable::now(self::GIO)->addDay()->startOfDay()->utc();

        return $den->lt($hetHomNay) ? $den : $hetHomNay;
    }

    /**
     * Dau va cuoi (khong gom) cua ky theo gio Viet Nam, doi sang gio luu trong co so du lieu.
     *
     * @param  array<string, mixed>  $loc
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private static function khoangThoiGian(array $loc): array
    {
        $thangNay = CarbonImmutable::now(self::GIO)->startOfMonth();
        $tuanNay = CarbonImmutable::now(self::GIO)->startOfWeek(CarbonInterface::MONDAY);
        // Bo loc nam tren duong dan: ngay viet sai thi coi nhu de trong.
        $ngay = fn (mixed $giaTri): ?CarbonImmutable => is_string($giaTri) && filled($giaTri)
            ? rescue(fn () => CarbonImmutable::parse($giaTri, self::GIO)->startOfDay(), null, false)
            : null;

        [$tu, $den] = match ($loc['ky'] ?? 'thang-nay') {
            'tuan-nay' => [$tuanNay, $tuanNay->addWeek()],
            'tuan-truoc' => [$tuanNay->subWeek(), $tuanNay],
            'thang-truoc' => [$thangNay->subMonth(), $thangNay],
            'khac' => [
                $ngay($loc['tu'] ?? null) ?? $thangNay->setDate(2000, 1, 1),
                ($ngay($loc['den'] ?? null) ?? CarbonImmutable::now(self::GIO)->startOfDay())->addDay(),
            ],
            default => [$thangNay, $thangNay->addMonth()],
        };

        return [$tu->utc(), $den->utc()];
    }

    // --- BC-02: chi tieu thang ---

    /**
     * Dat chi tieu thang cho ca cua hang. Chi nguoi dang phan cong o mot don vi CAP TREN THAT SU cua
     * $donVi (chuoi, vung, doanh nghiep) moi dat duoc, khong phai chinh quan ly cua hang do (khac voi
     * OrgUnit::queryVisibleTo, vi no gom ca chinh don vi) — theo muc 11 cua nghiep-vu.md. Chu doanh
     * nghiep luon dat duoc.
     *
     * @throws AuthorizationException
     */
    public static function datChiTieuCuaHang(User $nguoiDat, OrgUnit $donVi, CarbonImmutable $thang, int $soTien): void
    {
        if (! $nguoiDat->can(self::QUYEN_DAT_CHI_TIEU_THANG)) {
            throw new AuthorizationException('Bạn không có quyền đặt chỉ tiêu.');
        }

        if (! $nguoiDat->isOwner() && ! ($nguoiDat->activeUnit()?->laCapTrenCua($donVi) ?? false)) {
            throw new AuthorizationException('Chỉ cấp trên của cửa hàng mới đặt được chỉ tiêu cho cửa hàng đó.');
        }

        self::upsertChiTieu($thang, $donVi->id, null, $soTien);
    }

    /**
     * Chia mot phan chi tieu cua cua hang cho mot nhan vien dang phan cong tai dung cua hang do (ke ca
     * chia cho chinh nguoi dang chia, neu nguoi do cung ban hang tai day). Nguoi chia phai co $donVi
     * trong pham vi cua minh (chinh cua hang hoac cap tren).
     *
     * @throws AuthorizationException
     */
    public static function chiaChiTieuChoNhanVien(User $nguoiChia, OrgUnit $donVi, User $nhanVien, CarbonImmutable $thang, int $soTien): void
    {
        if (! $nguoiChia->can(self::QUYEN_DAT_CHI_TIEU_THANG)) {
            throw new AuthorizationException('Bạn không có quyền chia chỉ tiêu.');
        }

        if (! $nguoiChia->isOwner() && ! OrgUnit::queryVisibleTo($nguoiChia)->whereKey($donVi->id)->exists()) {
            throw new AuthorizationException('Cửa hàng này không thuộc phạm vi của bạn.');
        }

        if (! $nhanVien->assignments()->where('org_unit_id', $donVi->id)->exists()) {
            throw new AuthorizationException('Nhân viên này không có phân công đang làm tại cửa hàng này.');
        }

        self::upsertChiTieu($thang, $donVi->id, $nhanVien->id, $soTien);
    }

    /** Chi tieu da dat cho ca cua hang trong thang; null = chua dat (khac voi da dat bang 0). */
    public static function chiTieuCuaHang(OrgUnit $donVi, CarbonImmutable $thang): ?int
    {
        $dong = ChiTieuThang::query()->whereDate('thang', self::dauThang($thang))->where('don_vi_id', $donVi->id)->whereNull('nhan_vien_id')->first();

        return $dong?->so_tien;
    }

    /** Tong cac phan chi tieu da chia cho mot nhan vien trong thang, moi cua hang; null = chua duoc chia o dau ca. */
    public static function chiTieuCuaNguoi(User $nguoi, CarbonImmutable $thang): ?int
    {
        $query = PhamViTien::loc(ChiTieuThang::query()->whereDate('thang', self::dauThang($thang))->where('nhan_vien_id', $nguoi->id), $nguoi);

        return $query->exists() ? (int) $query->sum('so_tien') : null;
    }

    /** Phan chi tieu da chia rieng cho mot nhan vien tai dung mot cua hang trong thang; null = chua chia o do. */
    public static function chiTieuCuaNguoiTaiCuaHang(User $nguoi, OrgUnit $donVi, CarbonImmutable $thang): ?int
    {
        $dong = ChiTieuThang::query()->whereDate('thang', self::dauThang($thang))->where('don_vi_id', $donVi->id)->where('nhan_vien_id', $nguoi->id)->first();

        return $dong?->so_tien;
    }

    /**
     * Doanh thu da hoan thanh cua mot cua hang trong thang, de so voi chi tieu cua hang: gom ca don
     * tai quay va don truc tuyen do chinh cua hang nay xu ly (muc 11.4 cua nghiep-vu.md: don truc
     * tuyen chi tinh cho cua hang xu ly). % ca nhan van chi tinh don quay, qua doanhSoCaNhanThang.
     */
    public static function doanhThuCuaHangThang(OrgUnit $donVi, CarbonImmutable $thang): int
    {
        [$tu, $den] = self::khoangThoiGianCuaThang($thang);

        return (int) self::donHoanThanhTrongKhoang($tu, $den)
            ->where('don_hang.don_vi_id', $donVi->id)
            ->sum('tong_tien');
    }

    /** Doanh so ca nhan cua mot nguoi trong thang, cong don moi cua hang da ban (dung chung voi BC-01). */
    public static function doanhSoCaNhanThang(User $nguoi, CarbonImmutable $thang): int
    {
        [$tu, $den] = self::khoangThoiGianCuaThang($thang);
        $hang = self::theoNguoiBan(PhamViTien::loc(self::donHoanThanhTrongKhoang($tu, $den), $nguoi, 'don_hang.don_vi_id'), User::query()->whereKey($nguoi->id))->first();

        return (int) ($hang['tien'] ?? 0);
    }

    /**
     * Hoa hong tam tinh cua mot nguoi trong thang (BC-10), cong moi cua hang: tong dong hoa_hong theo
     * ghi_nhan_luc, da gom dong am cua tra hang va huy don. Khong tinh lai.
     */
    public static function hoaHongCaNhanThang(User $nguoi, CarbonImmutable $thang): int
    {
        [$tu, $den] = self::khoangThoiGianCuaThang($thang);

        return (int) PhamViTien::loc(DB::table('hoa_hong'), $nguoi)->where('nguoi_ban_id', $nguoi->id)
            ->where('ghi_nhan_luc', '>=', $tu)->where('ghi_nhan_luc', '<', $den)
            ->sum('so_tien');
    }

    /** Phan tram dat chi tieu; null khi chua co chi tieu hoac chi tieu bang 0 (khong chia cho 0). */
    public static function phanTramDat(int $doanhSo, ?int $chiTieu): ?float
    {
        return $chiTieu === null || $chiTieu === 0 ? null : round($doanhSo / $chiTieu * 100, 1);
    }

    /**
     * Hai nguoi cung luu mot to hop (thang, don vi, nhan vien) gan nhu cung luc chi con mot dong:
     * dung upsert mot lenh theo khoa khong trung cua bang, khong doc-roi-ghi qua hai buoc.
     */
    private static function upsertChiTieu(CarbonImmutable $thang, int $donViId, ?int $nhanVienId, int $soTien): void
    {
        $luc = CarbonImmutable::now();

        DB::table('chi_tieu_thang')->upsert(
            [[
                'thang' => self::dauThang($thang),
                'don_vi_id' => $donViId,
                'nhan_vien_id' => $nhanVienId,
                'so_tien' => $soTien,
                'created_at' => $luc,
                'updated_at' => $luc,
            ]],
            ['thang', 'don_vi_id', 'nhan_vien_id_khoa'],
            ['so_tien', 'updated_at'],
        );
    }

    private static function dauThang(CarbonImmutable $thang): string
    {
        return $thang->timezone(self::GIO)->startOfMonth()->toDateString();
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private static function khoangThoiGianCuaThang(CarbonImmutable $thang): array
    {
        $dau = $thang->timezone(self::GIO)->startOfMonth()->startOfDay();

        return [$dau->utc(), $dau->addMonth()->utc()];
    }
}
