<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Ma ghep noi de dien thoai cua nhan vien cung cua hang quet hang vao gio cua quay (quay-quet-bang-dien-thoai).
 * Luu trong bo dem, song 8 gio; moi gio chi co mot ma dang dung.
 */
final class GhepQuet
{
    public const HET_HIEU_LUC = 'Mã ghép đã hết hiệu lực. Nhờ quầy bấm "Quét bằng điện thoại" để lấy mã mới.';

    public static function tao(User $thuNgan, OrgUnit $cuaHang, string $khoaGio): string
    {
        self::ngung($khoaGio);
        $ma = Str::random(40);
        Cache::put('quet_ho.'.$ma, [
            'khoa' => $khoaGio,
            'cua_hang_id' => $cuaHang->id,
            'cua_hang' => $cuaHang->name,
            'nguoi_id' => $thuNgan->id,
            'ten' => $thuNgan->name,
        ], now()->addHours(8));
        Cache::put('quet_ho_cua.'.$khoaGio, $ma, now()->addHours(8));

        return $ma;
    }

    public static function dangDung(string $khoaGio): ?string
    {
        $ma = Cache::get('quet_ho_cua.'.$khoaGio);

        return is_string($ma) && Cache::has('quet_ho.'.$ma) ? $ma : null;
    }

    public static function ngung(string $khoaGio): void
    {
        $ma = Cache::pull('quet_ho_cua.'.$khoaGio);
        if (is_string($ma)) {
            Cache::forget('quet_ho.'.$ma);
        }
    }

    /**
     * Kiem tra moi lan dien thoai goi: ma con, nguoi quet duoc ban o dung cua hang, quay con ca mo o do.
     *
     * @return array{khoa: string, cua_hang: string, ten: string}
     *
     * @throws AuthorizationException
     */
    public static function mo(string $ma, User $nguoi): array
    {
        $g = $ma === '' ? null : Cache::get('quet_ho.'.$ma);
        if (! is_array($g)) {
            throw new AuthorizationException(self::HET_HIEU_LUC);
        }

        if (app(CaLamViec::class)->cuaHangDangLam($nguoi)->id !== $g['cua_hang_id']) {
            throw new AuthorizationException("Mã này của {$g['cua_hang']}. Chuyển sang cửa hàng đó để quét hộ.");
        }

        $thuNgan = User::query()->whereKey($g['nguoi_id'])->first();
        if ($thuNgan === null || app(CaLamViec::class)->dangMo($thuNgan)?->don_vi_id !== $g['cua_hang_id']) {
            Cache::forget('quet_ho.'.$ma);

            throw new AuthorizationException(self::HET_HIEU_LUC);
        }

        return ['khoa' => (string) $g['khoa'], 'cua_hang' => (string) $g['cua_hang'], 'ten' => (string) $g['ten']];
    }
}
