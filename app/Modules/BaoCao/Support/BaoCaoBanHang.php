<?php

namespace App\Modules\BaoCao\Support;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cach tinh dung chung cho bang tong quan va xep hang cua hang, de hai noi khong lech so.
 * $loc la gia tri bo loc gui tu trinh duyet, chua duoc kiem tra: ky, tu, den, don_vi_id.
 */
final class BaoCaoBanHang
{
    public const QUYEN_TONG_QUAN = 'View:TongQuan';

    public const QUYEN_DOANH_SO_THEO_NGUOI_BAN = 'View:DoanhSoTheoNguoiBan';

    public const KY = ['thang-nay' => 'Tháng này', 'thang-truoc' => 'Tháng trước', 'khac' => 'Khoảng ngày'];

    private const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * Don vi duoc tinh so: pham vi cua nguoi xem, giao voi don vi da chon. Chon ngoai pham vi thi rong.
     *
     * @param  array<string, mixed>  $loc
     * @return EloquentBuilder<OrgUnit>
     */
    public static function phamVi(User $user, array $loc): EloquentBuilder
    {
        $phamVi = OrgUnit::queryVisibleTo($user);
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
        // Bo loc nam tren duong dan: ngay viet sai thi coi nhu de trong.
        $ngay = fn (mixed $giaTri): ?CarbonImmutable => is_string($giaTri) && filled($giaTri)
            ? rescue(fn () => CarbonImmutable::parse($giaTri, self::GIO)->startOfDay(), null, false)
            : null;

        [$tu, $den] = match ($loc['ky'] ?? 'thang-nay') {
            'thang-truoc' => [$thangNay->subMonth(), $thangNay],
            'khac' => [
                $ngay($loc['tu'] ?? null) ?? $thangNay->setDate(2000, 1, 1),
                ($ngay($loc['den'] ?? null) ?? CarbonImmutable::now(self::GIO)->startOfDay())->addDay(),
            ],
            default => [$thangNay, $thangNay->addMonth()],
        };

        return [$tu->utc(), $den->utc()];
    }
}
