<?php

namespace App\Support;

use App\Models\BienThe;
use Illuminate\Support\Str;

/**
 * Sinh cac dong bien the con thieu tu gia tri thuoc tinh, cho bieu mau san pham. Chua ghi gi vao co so du lieu.
 */
final class ToHopBienThe
{
    public const TOI_DA = 50;

    /**
     * Giu nguyen dong da luu va dong da du thuoc tinh. Dong chua luu con thieu thuoc tinh thi thay bang to hop moi, lay lai gia da go.
     *
     * @param  array<string, array<string, mixed>>  $dong  trang thai o lap "bienThe"; dong da luu co khoa "record-..."
     * @param  list<string>  $giaTri1
     * @param  list<string>  $giaTri2  rong khi san pham chi co mot thuoc tinh
     * @return array<string, array<string, mixed>>
     */
    public static function them(array $dong, array $giaTri1, array $giaTri2, string $tienTo, int|string|null $giaChung): array
    {
        $daCo = [];
        $giaCu = [];

        foreach ($dong as $khoa => $d) {
            $a = trim((string) ($d['thuoc_tinh_1'] ?? ''));
            $b = $giaTri2 === [] ? '' : trim((string) ($d['thuoc_tinh_2'] ?? ''));

            if ($a !== '' && ($giaTri2 === [] || $b !== '')) {
                $daCo[self::khoa($a, $b)] = true;
            } elseif (! str_starts_with((string) $khoa, 'record-')) {
                $giaCu[self::khoa($a, '')] ??= $d['gia_ban'] ?? null;
                unset($dong[$khoa]);
            }
        }

        $moi = [];
        foreach ($giaTri1 as $a) {
            foreach ($giaTri2 ?: [''] as $b) {
                if (! isset($daCo[self::khoa($a, $b)])) {
                    $moi[] = [$a, $b];
                }
            }
        }

        $ma = self::maHang($moi, $tienTo, array_column($dong, 'ma_hang'));

        foreach ($moi as $i => [$a, $b]) {
            $dong[(string) Str::uuid()] = [
                'ma_hang' => $ma[$i],
                'ma_vach' => null,
                'gia_ban' => filled($giaChung) ? $giaChung : ($giaCu[self::khoa($a, '')] ?? $giaCu[self::khoa('', '')] ?? null),
                'thuoc_tinh_1' => $a,
                'thuoc_tinh_2' => $b === '' ? null : $b,
                'anh_id' => null,
                'dang_hoat_dong' => true,
            ];
        }

        return $dong;
    }

    /**
     * Bo khoang trang, gia tri rong va gia tri trung (khong phan biet hoa thuong).
     *
     * @param  array<mixed>  $giaTri
     * @return list<string>
     */
    public static function giaTri(array $giaTri): array
    {
        return array_values(collect($giaTri)
            ->map(fn (mixed $v): string => trim((string) $v))
            ->filter(fn (string $v): bool => $v !== '')
            ->unique(fn (string $v): string => mb_strtolower($v))
            ->all());
    }

    private static function khoa(string $a, string $b): string
    {
        return mb_strtolower($a.'|'.$b);
    }

    /**
     * Ma dang "AO-THUN-DO-M"; trung voi bieu mau hoac co so du lieu thi them so dem.
     *
     * @param  list<array{string, string}>  $toHop
     * @param  array<mixed>  $dangDung
     * @return list<string>
     */
    private static function maHang(array $toHop, string $tienTo, array $dangDung): array
    {
        $goc = array_map(
            fn (array $t): string => rtrim(Str::limit(implode('-', array_filter(array_map(self::ma(...), [$tienTo, ...$t]), fn (string $v): bool => $v !== '')), 45, ''), '-') ?: 'SP',
            $toHop,
        );
        $daDung = collect($dangDung)
            ->concat($goc === [] ? [] : BienThe::query()
                ->where(function ($truyVan) use ($goc): void {
                    foreach (array_unique($goc) as $ma) {
                        $truyVan->orWhere('ma_hang', 'like', $ma.'%');
                    }
                })
                ->pluck('ma_hang'))
            ->mapWithKeys(fn (mixed $ma): array => [mb_strtoupper((string) $ma) => true])
            ->all();

        $ketQua = [];
        foreach ($goc as $ma) {
            for ($thu = $ma, $so = 2; isset($daDung[$thu]); $so++) {
                $thu = $ma.'-'.$so;
            }
            $daDung[$thu] = true;
            $ketQua[] = $thu;
        }

        return $ketQua;
    }

    private static function ma(string $chu): string
    {
        return strtoupper(Str::slug($chu));
    }
}
