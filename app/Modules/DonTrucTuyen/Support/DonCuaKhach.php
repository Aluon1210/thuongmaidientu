<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Models\Anh;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Don hang mot tai khoan duoc xem tren trang web. Day la ranh gioi quyen: moi trang don hang phai di qua truyVan().
 */
final class DonCuaKhach
{
    public const TRANG_THAI = [
        'cho_tra_tien' => 'Chờ trả tiền',
        'het_han' => 'Hết hạn trả tiền',
        'cho_xac_nhan' => 'Chờ xác nhận',
        'dang_giao' => 'Đang giao',
        'hoan_thanh' => 'Hoàn thành',
        'giao_that_bai' => 'Giao không thành',
        'da_huy' => 'Đã hủy',
    ];

    /** Tab cua danh sach don => [nhan, cac trang thai]; rong la tat ca. */
    public const TAB = [
        'tat-ca' => ['Tất cả', []],
        'tiep-nhan' => ['Đang tiếp nhận', ['cho_tra_tien', 'cho_xac_nhan']],
        'dang-giao' => ['Đang giao', ['dang_giao']],
        'da-giao' => ['Đã giao', ['hoan_thanh']],
        'da-huy' => ['Đã hủy', ['da_huy', 'giao_that_bai', 'het_han']],
    ];

    private const GIO = 'Asia/Ho_Chi_Minh';

    public const KENH = [
        'tai_quay' => 'Mua tại cửa hàng',
        'truc_tuyen' => 'Đặt trên trang web',
    ];

    /**
     * Don tren web do chinh tai khoan dat, va moi don cua khach hang da xac minh so dien thoai.
     * Don tai quay ma nhan vien lap (nguoi_tao_id la nhan vien) khong tinh la cua nhan vien do.
     */
    public static function truyVan(User $user): Builder
    {
        return DB::table('don_hang')
            ->join('org_units', 'org_units.id', '=', 'don_hang.don_vi_id')
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $tuDat) => $tuDat->where('don_hang.kenh', 'truc_tuyen')->where('don_hang.nguoi_tao_id', $user->id))
                ->orWhereIn('don_hang.khach_hang_id', DB::table('khach_hang')->where('tai_khoan_id', $user->id)->select('id')))
            // Khong lay gia von hay ma nhan vien ra trang cua khach.
            ->select([
                'don_hang.id', 'don_hang.kenh', 'don_hang.trang_thai', 'don_hang.don_goc_id', 'don_hang.nguoi_tao_id', 'don_hang.tong_tien',
                'don_hang.tien_giam_gia', 'don_hang.tien_tru_diem', 'don_hang.ten_nguoi_nhan', 'don_hang.so_dien_thoai_nhan', 'don_hang.dia_chi_giao',
                'don_hang.ghi_chu', 'don_hang.created_at', 'don_hang.don_vi_id', 'org_units.name as cua_hang',
            ]);
    }

    /** Loc them tren truyVan(): tab trang thai va khoang ngay (tinh ca hai dau, theo gio Viet Nam). */
    public static function loc(Builder $truyVan, string $tab, string $tu, string $den): Builder
    {
        $trangThai = self::TAB[$tab][1] ?? [];

        return $truyVan
            // Don tra hang chi nam o "Tat ca".
            ->when($trangThai !== [], fn (Builder $q) => $q->whereIn('don_hang.trang_thai', $trangThai)->whereNull('don_hang.don_goc_id'))
            ->where('don_hang.created_at', '>=', Carbon::parse($tu, self::GIO)->startOfDay()->utc())
            ->where('don_hang.created_at', '<', Carbon::parse($den, self::GIO)->addDay()->startOfDay()->utc());
    }

    /**
     * Don da tra mot phan hay het. Chi truyen ma don da lay qua truyVan().
     *
     * @param  list<int>  $idDon
     * @return array<int, string> don chua tra khong co khoa
     */
    public static function daTra(array $idDon): array
    {
        $nhan = [];
        foreach (TraCuuHoaDon::mon($idDon) as $don => $mon) {
            // Dong cua chinh don tra hang co da_tra = 0.
            $tra = array_sum(array_column($mon, 'da_tra'));
            if ($tra > 0) {
                $nhan[$don] = $tra >= array_sum(array_column($mon, 'so_luong')) ? 'Đã trả hàng' : 'Đã trả một phần';
            }
        }

        return $nhan;
    }

    /**
     * Mon dau tien, anh cua no va so loai hang con lai. Chi truyen ma don da lay qua truyVan().
     *
     * @param  list<int>  $idDon
     * @return array<int, array{ten: string, anh: string|null, khac: int}>
     */
    public static function mon(array $idDon): array
    {
        $dong = DB::table('chi_tiet_don_hang')
            ->join('bien_the', 'bien_the.id', '=', 'chi_tiet_don_hang.bien_the_id')
            ->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->whereIn('don_hang_id', $idDon)
            ->orderBy('chi_tiet_don_hang.id')
            ->get(['don_hang_id', 'ten_hang', 'bien_the_id', 'bien_the.anh_id', 'san_pham.anh_dai_dien_id'])
            ->groupBy('don_hang_id');

        $anh = Anh::query()->with('media')
            ->whereIn('id', $dong->map(fn ($d) => $d->first()->anh_id ?? $d->first()->anh_dai_dien_id)->filter())
            ->get()
            ->keyBy('id');

        return $dong->map(function ($d) use ($anh) {
            $dau = $d->first();
            $tep = $anh->get($dau->anh_id ?? $dau->anh_dai_dien_id ?? 0);

            return [
                'ten' => $dau->ten_hang,
                'anh' => $tep?->getFirstMediaUrl('tep', 'thu_nho') ?: null,
                // Hang bao hanh moi may mot dong, nen dem theo bien the.
                'khac' => $d->unique('bien_the_id')->count() - 1,
            ];
        })->all();
    }
}
