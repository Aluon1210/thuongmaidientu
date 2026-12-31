<?php

namespace App\Modules\Nen\Support;

use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * So dien thoai nhieu nuoc, mau so theo config/quoc-gia.php (docs/nghiep-vu.md muc 8).
 * Dang luu: so Viet Nam la 0xxxxxxxxx nhu cu; so nuoc khac la +dau_so + so bo so 0 dau.
 */
final class SoDienThoai
{
    /** Nuoc co so luu dang trong nuoc (khong kem dau so), va la nuoc mac dinh. */
    private const GOC = 'VN';

    /** Nuoc cua don vi dang lam viec; khach va nguoi chua co don vi thi la nuoc dang chon tren trang ban hang. */
    public static function maNuocDangLam(): string
    {
        $nguoi = auth()->user();
        $donVi = $nguoi instanceof User ? $nguoi->activeUnit() : null;

        return $donVi === null ? NuocWeb::ma() : self::maNuocCua($donVi);
    }

    /** Nuoc cua don vi; doanh nghiep hoac khong co don vi thi la Viet Nam. */
    public static function maNuocCua(?OrgUnit $donVi): string
    {
        return $donVi?->nuoc->ma_quoc_gia ?? self::GOC;
    }

    /** Dang de luu; khong nhan ra duoc thi tra ve so da bo dau cach. */
    public static function chuanHoa(string $so, ?string $maNuoc = null): string
    {
        return self::nhan($so, $maNuoc) ?? self::boDau($so);
    }

    /** Goi tren so nguoi dung go: so da chuan hoa cua nuoc khac noi nhap (+84 go o Lao) khong con dau so de nhan ra. */
    public static function hopLe(string $so, ?string $maNuoc = null): bool
    {
        return self::nhan($so, $maNuoc) !== null;
    }

    /** Cau bao loi neu dang dung cua nuoc: theo dau so da go, khong co thi theo noi nhap. */
    public static function baoLoi(string $so, ?string $maNuoc = null): string
    {
        $so = self::boDau($so);
        foreach (config('quoc-gia') as $nuoc) {
            if (str_starts_with($so, '+'.$nuoc['dau_so'])) {
                return $nuoc['bao_loi_so'];
            }
        }

        return config('quoc-gia.'.($maNuoc ?? self::maNuocDangLam()).'.bao_loi_so');
    }

    /** Luat kiem tra cho Validator, chay tren so chua chuan hoa; chuanHoa() sau khi qua. */
    public static function luat(?string $maNuoc = null): Closure
    {
        return function (string $o, mixed $so, Closure $tuChoi) use ($maNuoc): void {
            if (! self::hopLe((string) $so, $maNuoc)) {
                $tuChoi(self::baoLoi((string) $so, $maNuoc));
            }
        };
    }

    /** So de hien: cung nuoc voi nguoi xem thi dang trong nuoc, khac nuoc thi kem dau so. */
    public static function hien(?string $so, ?string $maNuocXem = null): ?string
    {
        $tach = $so === null ? null : self::tach($so);
        if ($tach === null) {
            return $so;
        }
        [$ma, $trongNuoc] = $tach;
        $nuoc = config("quoc-gia.{$ma}");
        $cungNuoc = $ma === ($maNuocXem ?? self::maNuocDangLam());
        // So Viet Nam hien cho nguoi Viet giu nguyen nhu truoc.
        if ($cungNuoc && $ma === self::GOC) {
            return $so;
        }

        $chu = substr($trongNuoc, 1);
        $phan = [];
        foreach ($nuoc['nhom_so'] as $dai) {
            $phan[] = substr($chu, 0, $dai);
            $chu = substr($chu, $dai);
        }

        return ($cungNuoc ? '0' : "+{$nuoc['dau_so']} ").implode(' ', $phan);
    }

    /**
     * Loc theo mot phan so. Go dang trong nuoc (020 ...) van ra so luu kem dau so (+85620...).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function loc(Builder $query, string $cot, string $tu): Builder
    {
        $so = self::chuanHoa($tu, self::GOC);
        $mau = [$so];
        if (str_starts_with($so, '0')) {
            foreach (config('quoc-gia') as $ma => $nuoc) {
                if ($ma !== self::GOC) {
                    $mau[] = '+'.$nuoc['dau_so'].substr($so, 1);
                }
            }
        }

        return $query->where(function (Builder $q) use ($cot, $mau): void {
            foreach ($mau as $m) {
                $q->orWhere($cot, 'like', '%'.addcslashes($m, '%_\\').'%');
            }
        });
    }

    private static function boDau(string $so): string
    {
        return preg_replace('/[\s.\-()]+/', '', $so) ?? '';
    }

    /** So nguoi dung go thanh dang luu; null khi khong dung dang. */
    private static function nhan(string $so, ?string $maNuoc): ?string
    {
        $so = self::boDau($so);

        // Co dau so quoc te (co hoac khong co dau +).
        foreach (config('quoc-gia') as $ma => $nuoc) {
            if (preg_match('/^\+?'.$nuoc['dau_so'].'(\d+)$/', $so, $khop) && preg_match($nuoc['mau_so'], '0'.$khop[1])) {
                return self::dangLuu($ma, '0'.$khop[1]);
            }
        }
        $maNuoc ??= self::maNuocDangLam();

        return preg_match(config("quoc-gia.{$maNuoc}.mau_so"), $so) ? self::dangLuu($maNuoc, $so) : null;
    }

    private static function dangLuu(string $ma, string $trongNuoc): string
    {
        return $ma === self::GOC ? $trongNuoc : '+'.config("quoc-gia.{$ma}.dau_so").substr($trongNuoc, 1);
    }

    /**
     * Tach so dang luu thanh [ma nuoc, so trong nuoc].
     *
     * @return array{0: string, 1: string}|null
     */
    private static function tach(string $so): ?array
    {
        foreach (config('quoc-gia') as $ma => $nuoc) {
            $dauSo = '+'.$nuoc['dau_so'];
            $trongNuoc = match (true) {
                $ma === self::GOC => $so,
                str_starts_with($so, $dauSo) => '0'.substr($so, strlen($dauSo)),
                default => null,
            };
            if ($trongNuoc !== null && preg_match($nuoc['mau_so'], $trongNuoc)) {
                return [$ma, $trongNuoc];
            }
        }

        return null;
    }
}
