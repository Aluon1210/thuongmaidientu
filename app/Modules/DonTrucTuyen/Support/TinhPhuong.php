<?php

namespace App\Modules\DonTrucTuyen\Support;

/** Danh sach tinh, phuong kem toa do trung tam, de khach chon noi giao (WEB-08). */
final class TinhPhuong
{
    /** Xa hon chung nay do (khoang 110 km) so voi moi phuong thi coi nhu ngoai Viet Nam. */
    private const XA_NHAT = 1.0;

    /** @return array<int, string> ma tinh => ten */
    public static function tinh(): array
    {
        return array_map(fn (array $t): string => $t[0], self::duLieu());
    }

    /** @return array<int, string> ma phuong => ten; rong khi khong co tinh nay */
    public static function phuong(int $maTinh): array
    {
        return array_map(fn (array $p): string => $p[0], self::duLieu()[$maTinh][1] ?? []);
    }

    /** @return array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float}|null */
    public static function tim(int $maPhuong): ?array
    {
        foreach (self::duLieu() as $maTinh => [$tinh, $phuong]) {
            if (isset($phuong[$maPhuong])) {
                [$ten, $viDo, $kinhDo] = $phuong[$maPhuong];

                return ['ma' => $maPhuong, 'ten' => $ten, 'ma_tinh' => $maTinh, 'tinh' => $tinh, 'vi_do' => $viDo, 'kinh_do' => $kinhDo];
            }
        }

        return null;
    }

    /**
     * Phuong co trung tam gan toa do nhat; null khi toa do o ngoai Viet Nam.
     *
     * @return array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float}|null
     */
    public static function ganNhat(float $viDo, float $kinhDo): ?array
    {
        $ma = null;
        $gan = self::XA_NHAT ** 2;
        // Kinh do co lai theo vi do; trong tam 110 km khong can cong thuc mat cau.
        $co = cos(deg2rad($viDo));

        foreach (self::duLieu() as [, $phuong]) {
            foreach ($phuong as $maPhuong => [, $v, $k]) {
                $xa = ($v - $viDo) ** 2 + (($k - $kinhDo) * $co) ** 2;
                if ($xa < $gan) {
                    [$ma, $gan] = [$maPhuong, $xa];
                }
            }
        }

        return $ma === null ? null : self::tim($ma);
    }

    /** @return array<int, array{string, array<int, array{string, float, float}>}> */
    private static function duLieu(): array
    {
        static $duLieu = null;

        return $duLieu ??= require resource_path('du-lieu/tinh-phuong.php');
    }
}
