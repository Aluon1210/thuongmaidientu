<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Modules\Nen\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Gio cua quay trong bo dem: ma bien the => so luong. Dung chung cho man Ban hang va trang Quet ho
 * (quay-quet-bang-dien-thoai), moi lan ghi deu giu khoa de may tinh va dien thoai cung ghi khong mat mon.
 */
final class GioQuay
{
    /** @return array<int, int> */
    public static function doc(string $khoa): array
    {
        return Cache::get($khoa, []);
    }

    /**
     * @param  callable(array<int, int>): array<int, int>  $doi
     * @return array<int, int>
     *
     * @throws LockTimeoutException
     */
    public static function sua(string $khoa, callable $doi): array
    {
        return Cache::lock('gio-quay:'.$khoa, 5)->block(3, function () use ($khoa, $doi): array {
            $gio = $doi(self::doc($khoa));
            Cache::put($khoa, $gio, now()->addDay());
            if ($gio === []) {
                Cache::forget($khoa.'.nguoi_quet');
            }

            return $gio;
        });
    }

    /** @param array<int, int> $daBan */
    public static function bot(string $khoa, array $daBan): void
    {
        self::sua($khoa, function (array $gio) use ($daBan): array {
            foreach ($daBan as $ma => $so) {
                $con = ($gio[$ma] ?? 0) - $so;
                if ($con > 0) {
                    $gio[$ma] = $con;
                } else {
                    unset($gio[$ma]);
                }
            }

            return $gio;
        });
    }

    /** @return array<int, string> ma bien the => ten nguoi quet ho bang dien thoai */
    public static function nguoiQuet(string $khoa): array
    {
        return Cache::get($khoa.'.nguoi_quet', []);
    }

    /**
     * Ghi so luong moi neu ban duoc. Giam thi luon duoc, de sua gio khi so con da it di.
     *
     * @param  callable(int): mixed  $so  nhan so dang co trong gio, tinh trong khoa
     * @return array{ok: bool, cau: string}
     */
    public static function dat(User $nguoi, string $khoa, int $bienThe, callable $so, ?string $nguoiQuet = null): array
    {
        try {
            return Cache::lock('gio-quay:'.$khoa, 5)->block(3, function () use ($nguoi, $khoa, $bienThe, $so, $nguoiQuet): array {
                $gio = self::doc($khoa);
                $cu = $gio[$bienThe] ?? 0;

                if ($cu === 0 && count($gio) >= HangTaiQuay::TOI_DA_DONG) {
                    return ['ok' => false, 'cau' => 'Chưa thêm · Một đơn tối đa '.HangTaiQuay::TOI_DA_DONG.' mặt hàng.'];
                }

                $dong = HangTaiQuay::gio($nguoi, [$bienThe => $so($cu)])['dong'][0];
                $moi = $dong['so_luong'];
                // so_luong = 0 la go sai; con lai thi loi chi chan khi tang (hoac hang khong con ban).
                if ($dong['loi'] !== null && ($moi === 0 || $moi > $cu || ! $dong['con_ban'])) {
                    return ['ok' => false, 'cau' => ($cu === 0 ? 'Chưa thêm' : 'Chưa đổi').' · '.$dong['loi']];
                }

                $gio[$bienThe] = $moi;
                Cache::put($khoa, $gio, now()->addDay());
                if ($nguoiQuet !== null) {
                    $ten = self::nguoiQuet($khoa);
                    $ten[$bienThe] = $nguoiQuet;
                    Cache::put($khoa.'.nguoi_quet', $ten, now()->addDay());
                }

                return ['ok' => true, 'cau' => ($moi > $cu ? 'Đã thêm' : 'Đã đổi')." · {$dong['ten']}: {$moi} trong giỏ."];
            });
        } catch (LockTimeoutException) {
            return ['ok' => false, 'cau' => 'Chưa thêm · Giỏ đang bận, thử lại.'];
        }
    }
}
