<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tra cuu hoa don va bao hanh (the QUAY-11): ngoai le co chu dich voi pham vi don vi.
 * Chi khop dung so dien thoai, ma don hoac se-ri; khong tra gia, gia von hay thong tin khach.
 */
class TraCuuHoaDon
{
    public const QUYEN = 'TraCuu:DonHang';

    public const TOI_DA = 50;

    /**
     * @return array{don: list<array{ma: string, ngay_mua: string, cua_hang: string, mon: list<array{ten: string, so_luong: int, da_tra: int, so_seri: string|null, bao_hanh_den: string|null, con_bao_hanh: bool|null}>}>, con_nua: bool}
     *
     * @throws AuthorizationException
     */
    public static function tim(User $nguoi, string $tuKhoa): array
    {
        if (! $nguoi->is_active || ! $nguoi->can(self::QUYEN)) {
            throw new AuthorizationException('Bạn không có quyền tra cứu hóa đơn.');
        }

        $tuKhoa = trim($tuKhoa);

        if ($tuKhoa === '' || mb_strlen($tuKhoa) > 100) {
            return ['don' => [], 'con_nua' => false];
        }

        $don = self::donKhop($tuKhoa)
            ->join('org_units', 'org_units.id', '=', 'don_hang.don_vi_id')
            // Don chua xong, da huy hay giao khong thanh thi khong co bao hanh; don tra chi tinh vao so da tra.
            ->where('don_hang.trang_thai', 'hoan_thanh')
            ->whereNull('don_hang.don_goc_id')
            ->orderByDesc('don_hang.hoan_thanh_luc')->orderByDesc('don_hang.id')
            ->limit(self::TOI_DA + 1)
            ->get(['don_hang.id', 'don_hang.hoan_thanh_luc', 'org_units.name as cua_hang']);

        $conNua = $don->count() > self::TOI_DA;
        $don = $don->take(self::TOI_DA);
        $mon = self::mon($don->pluck('id')->all());

        return [
            'don' => array_values($don->map(fn (\stdClass $d): array => [
                'ma' => TienIch::ma((int) $d->id),
                'ngay_mua' => TienIch::ngay($d->hoan_thanh_luc),
                'cua_hang' => (string) $d->cua_hang,
                'mon' => $mon[$d->id] ?? [],
            ])->all()),
            'con_nua' => $conNua,
        ];
    }

    /**
     * Ca ba cach cung luc: se-ri co the trong giong so dien thoai. Tra rieng tung cach roi gop ma don:
     * ghep bang OR thi MariaDB doc het don hoan thanh thay vi dung chi muc (VH-06).
     */
    private static function donKhop(string $tuKhoa): Builder
    {
        $id = DB::table('chi_tiet_don_hang')->where('so_seri', $tuKhoa)->pluck('don_hang_id');
        $so = SoDienThoai::chuanHoa($tuKhoa);

        if (preg_match(SoDienThoai::DANG, $so)) {
            $id = $id->merge(DB::table('don_hang')->whereIn('khach_hang_id', DB::table('khach_hang')->where('so_dien_thoai', $so)->select('id'))->pluck('id'));
        }
        // Ma don phai dung dang tren hoa don: go thieu so thi khong ra don khac.
        if (preg_match('/^DH(\d{6,18})\z/i', $tuKhoa, $khop) && strcasecmp(TienIch::ma((int) $khop[1]), $tuKhoa) === 0) {
            $id->push((int) $khop[1]);
        }

        return DB::table('don_hang')->whereIn('don_hang.id', $id->unique()->values());
    }

    /**
     * Dong hang cua cac don, kem so da tra va han bao hanh; dung chung voi lich su mua cua khach (KH-01).
     *
     * @param  array<int, mixed>  $idDon
     * @param  array<int, mixed>  $coGia  don duoc hien don gia; don khac khong co khoa don_gia
     * @return array<int, list<array{ten: string, so_luong: int, da_tra: int, so_seri: string|null, bao_hanh_den: string|null, con_bao_hanh: bool|null, don_gia?: int}>>
     */
    public static function mon(array $idDon, array $coGia = []): array
    {
        $dong = DB::table('chi_tiet_don_hang')->whereIn('don_hang_id', $idDon)->orderBy('id')
            ->get(['id', 'don_hang_id', 'ten_hang', 'so_luong', 'don_gia', 'so_seri', 'bao_hanh_den']);

        // Dong tra co so luong am, tro ve dong goc.
        $daTra = DB::table('chi_tiet_don_hang as tra')
            ->join('don_hang', 'don_hang.id', '=', 'tra.don_hang_id')
            ->where('don_hang.trang_thai', 'hoan_thanh')
            ->whereIn('tra.dong_goc_id', $dong->pluck('id'))
            ->groupBy('tra.dong_goc_id')
            ->selectRaw('tra.dong_goc_id, sum(tra.so_luong) as tong')
            ->pluck('tong', 'dong_goc_id');

        $homNay = now('Asia/Ho_Chi_Minh')->toDateString();
        $ketQua = [];

        foreach ($dong as $d) {
            $han = $d->bao_hanh_den === null ? null : substr((string) $d->bao_hanh_den, 0, 10);
            $ketQua[(int) $d->don_hang_id][] = [
                'ten' => (string) $d->ten_hang,
                'so_luong' => (int) $d->so_luong,
                'da_tra' => abs((int) ($daTra[$d->id] ?? 0)),
                'so_seri' => $d->so_seri === null ? null : (string) $d->so_seri,
                'bao_hanh_den' => $han === null ? null : Carbon::parse($han)->format('d/m/Y'),
                // Ngay cuoi van con han.
                'con_bao_hanh' => $han === null ? null : $han >= $homNay,
            ] + (in_array($d->don_hang_id, $coGia) ? ['don_gia' => (int) $d->don_gia] : []);
        }

        return $ketQua;
    }
}
