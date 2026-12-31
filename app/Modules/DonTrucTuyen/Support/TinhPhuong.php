<?php

namespace App\Modules\DonTrucTuyen\Support;

/**
 * Danh sach tinh, phuong (hoac huyen) kem toa do trung tam, de khach chon noi giao (WEB-08).
 * Moi nuoc mot tep (config quoc-gia.<ma>.noi_giao.tep); khong ghi ma nuoc thi la nuoc khach dang chon.
 */
final class TinhPhuong
{
    /** Xa hon chung nay do (khoang 110 km) so voi moi phuong thi coi nhu ngoai nuoc do. */
    private const XA_NHAT = 1.0;

    /** @return array<int, string> ma tinh => ten */
    public static function tinh(?string $maNuoc = null): array
    {
        return array_map(fn (array $t): string => $t[0], self::duLieu($maNuoc));
    }

    /** @return array<int, string> ma phuong => ten; rong khi khong co tinh nay */
    public static function phuong(int $maTinh, ?string $maNuoc = null): array
    {
        return array_map(fn (array $p): string => $p[0], self::duLieu($maNuoc)[$maTinh][1] ?? []);
    }

    /** @return array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float}|null */
    public static function tim(int $maPhuong, ?string $maNuoc = null): ?array
    {
        foreach (self::duLieu($maNuoc) as $maTinh => [$tinh, $phuong]) {
            if (isset($phuong[$maPhuong])) {
                [$ten, $viDo, $kinhDo] = $phuong[$maPhuong];

                return ['ma' => $maPhuong, 'ten' => $ten, 'ma_tinh' => $maTinh, 'tinh' => $tinh, 'vi_do' => $viDo, 'kinh_do' => $kinhDo];
            }
        }

        return null;
    }

    /**
     * Phuong co trung tam gan toa do nhat; null khi toa do o ngoai nuoc do.
     *
     * @return array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float}|null
     */
    public static function ganNhat(float $viDo, float $kinhDo, ?string $maNuoc = null): ?array
    {
        $ma = null;
        $gan = self::XA_NHAT ** 2;
        // Kinh do co lai theo vi do; trong tam 110 km khong can cong thuc mat cau.
        $co = cos(deg2rad($viDo));

        foreach (self::duLieu($maNuoc) as [, $phuong]) {
            foreach ($phuong as $maPhuong => [, $v, $k]) {
                $xa = ($v - $viDo) ** 2 + (($k - $kinhDo) * $co) ** 2;
                if ($xa < $gan) {
                    [$ma, $gan] = [$maPhuong, $xa];
                }
            }
        }

        return $ma === null ? null : self::tim($ma, $maNuoc);
    }

    /** @return array<int, array{string, array<int, array{string, float, float}>}> */
    private static function duLieu(?string $maNuoc): array
    {
        static $duLieu = [];
        $tep = config('quoc-gia.'.($maNuoc ?? NuocWeb::ma()).'.noi_giao.tep');

        return $duLieu[$tep] ??= require $tep;
    }

    /**
     * Nhan o chon cap 1, cap 2 va noi mac dinh cua nuoc.
     *
     * @return array{tep: string, cap_1: string, cap_2: string, goi_tat: string, mac_dinh: int|null}
     */
    public static function cauHinh(?string $maNuoc = null): array
    {
        return config('quoc-gia.'.($maNuoc ?? NuocWeb::ma()).'.noi_giao');
    }
}
