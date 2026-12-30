<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Models\SanPham;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\TraCuuHoaDon;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;

/**
 * Hoa don giay 80 mm cua don tai quay (the QUAY-05). Moi so lay tu du lieu da luu cua don,
 * khong doc gia hay cai dat hien tai.
 */
class HoaDon
{
    /** Hoa don co gia tien nen, khac voi tra cuu bao hanh, chi in duoc don trong pham vi cua hang. */
    public static function inDuoc(User $nguoi, DonHang $don): bool
    {
        return $nguoi->is_active
            && ($nguoi->can(CaLamViec::QUYEN) || $nguoi->can(TraCuuHoaDon::QUYEN))
            && $nguoi->canAccessUnit($don->donVi);
    }

    /**
     * Don tai quay da thu tien, ke ca da huy; don tra hang co mau rieng (QUAY-10).
     *
     * @return Builder<DonHang>
     */
    public static function truyVan(): Builder
    {
        return DonHang::query()->with('donVi')
            ->where('kenh', 'tai_quay')
            ->whereIn('trang_thai', ['hoan_thanh', 'da_huy'])
            ->whereNull('don_goc_id');
    }

    /**
     * Trong cac ma dua vao, ma nao nguoi nay in lai duoc.
     *
     * @param  list<string>  $ma
     * @return list<string>
     */
    public static function maInDuoc(User $nguoi, array $ma): array
    {
        return array_values(self::truyVan()->whereIn('id', array_map(self::id(...), $ma))->get()
            ->filter(fn (DonHang $don): bool => self::inDuoc($nguoi, $don))
            ->map(fn (DonHang $don): string => $don->ma())->all());
    }

    public static function id(string $ma): int
    {
        return (int) substr($ma, 2);
    }

    /**
     * Du lieu cho mau filament.hoa-don.
     *
     * @param  int|null  $dua  tien mat khach dua, chi co ngay sau khi ban; khong luu nen in lai thi bo
     * @return array<string, mixed>
     */
    public static function duLieu(DonHang $don, ?int $dua = null): array
    {
        $khoan = DB::table('thanh_toan')->where(['don_hang_id' => $don->id, 'trang_thai' => 'da_thanh_toan'])->orderBy('id')->get(['hinh_thuc', 'so_tien']);
        $tienMat = (int) $khoan->where('hinh_thuc', 'tien_mat')->sum('so_tien');
        $daHuy = $don->trang_thai === 'da_huy';

        return [
            'don' => $don,
            'tienTe' => OrgUnit::tienTeCua($don->don_vi_id),
            'daHuy' => $daHuy,
            'thue' => self::thue($don),
            'khoan' => $khoan->map(fn (\stdClass $k): array => [
                'ten' => ($k->so_tien < 0 ? 'Hoàn ' : '').(GhiThanhToan::TAI_QUAY[$k->hinh_thuc] ?? $k->hinh_thuc),
                'so_tien' => (int) $k->so_tien,
            ])->all(),
            // So tren duong dan: khong du tra phan tien mat da luu thi khong in.
            'dua' => ! $daHuy && $tienMat > 0 && $dua !== null && $dua >= $tienMat ? $dua : null,
            'thoi' => (int) $dua - $tienMat,
            // Don lap truoc HD-02 khong co dong nao: khong in gi.
            'hoaDonDienTu' => HoaDonDienTu::query()->where(['don_hang_id' => $don->id, 'loai' => 'goc'])->first(),
            ...self::maVach($don->ma()),
        ];
    }

    /**
     * Tien hang da gom thue: tach theo tung thue suat luc ban, giam gia va tru diem chia theo ty le
     * tien hang, cung cach voi BaoCaoBanHang::doanhThuTruocThue.
     *
     * @return list<array{ten: string, tien: int|null}> tien null la nhom khong co thue
     */
    private static function thue(DonHang $don): array
    {
        $tienHang = (int) $don->getAttribute('tien_hang');
        $conLai = $tienHang > 0 ? (int) $don->tong_tien / $tienHang : 0;

        return array_values($don->chiTiet->groupBy('thue_suat')->map(function ($dong, $ma) use ($conLai): array {
            if (! is_numeric($ma)) {
                return ['ten' => SanPham::THUE_SUAT[$ma] ?? (string) $ma, 'tien' => null];
            }
            $tien = $dong->sum(fn (ChiTietDonHang $d): int => $d->don_gia * $d->so_luong) * $conLai;

            return ['ten' => 'Thuế GTGT '.$ma.'%', 'tien' => (int) round($tien - $tien / (1 + (float) $ma / 100))];
        })->all());
    }

    /** @return array{svg: string, rong: float} */
    private static function maVach(string $ma): array
    {
        $maVach = (new TypeCode128)->getBarcode($ma);
        // Theo cham may in 203 dpi (0,125 mm) nhu InTem; 72 mm in duoc, le trang 10 vach moi ben.
        $vach = min(0.375, floor(72 / ($maVach->getWidth() + 20) / 0.125) * 0.125);

        return [
            'svg' => (new SvgRenderer)->setSvgType(SvgRenderer::TYPE_SVG_INLINE)->render($maVach, $maVach->getWidth(), 14 / $vach),
            'rong' => $maVach->getWidth() * $vach,
        ];
    }
}
