<?php

namespace App\Support;

use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * "Con hang o dau": ngoai le co chu dich voi pham vi don vi, moi nhan vien xem duoc cua hang cua moi chuoi.
 * Chi lay dung cac cot duoc phep, khong co gia von, gia tri ton hay doanh thu (thiet ke: kho-13).
 */
class TraCuuConHang
{
    /** So mat hang toi da tra ve khi tim theo ten. */
    public const TOI_DA = 20;

    /**
     * Khop dung ma vach, roi dung ma hang, roi ten san pham chua tu khoa.
     *
     * @return list<array{bien_the_id: int, ten: string, ma_hang: string, ma_vach: string|null, ngung_ban: bool}>
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public static function tim(User $nguoi, string $tuKhoa): array
    {
        self::chiNhanVien($nguoi);
        $tuKhoa = trim($tuKhoa);
        Validator::make(['tu_khoa' => $tuKhoa], ['tu_khoa' => ['required', 'string', 'max:255']], [], ['tu_khoa' => 'mã hoặc tên'])->validate();

        $dong = self::matHang()->where('bien_the.ma_vach', $tuKhoa)->get();
        if ($dong->isEmpty()) {
            $dong = self::matHang()->where('bien_the.ma_hang', $tuKhoa)->get();
        }
        if ($dong->isEmpty()) {
            $dong = self::matHang()->where('san_pham.ten', 'like', "%{$tuKhoa}%")
                ->orderBy('san_pham.ten')->orderBy('bien_the.id')->limit(self::TOI_DA)->get();
        }

        return array_values($dong->map(fn (\stdClass $d): array => [
            'bien_the_id' => (int) $d->id,
            'ten' => TienIch::tenBienThe($d),
            'ma_hang' => (string) $d->ma_hang,
            'ma_vach' => $d->ma_vach === null ? null : (string) $d->ma_vach,
            'ngung_ban' => ! ($d->sp_ban && $d->bt_ban),
        ])->all());
    }

    /**
     * Cua hang dang hoat dong con mat hang, gan don vi dang lam truoc; thieu toa do thi xep theo ten.
     *
     * @return array{xep_theo: string, cua_hang: list<array{ten: string, dia_chi: string|null, dien_thoai: string|null, so_con: int, km: float|null, la_noi_dang_lam: bool}>}
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public static function noiCon(User $nguoi, int $bienTheId): array
    {
        self::chiNhanVien($nguoi);
        $hang = self::matHang()->where('bien_the.id', $bienTheId)->first()
            ?? throw ValidationException::withMessages(['bien_the_id' => 'Mặt hàng không tồn tại.']);
        if (! ($hang->sp_ban && $hang->bt_ban)) {
            throw ValidationException::withMessages(['bien_the_id' => 'Mặt hàng đã ngừng bán.']);
        }

        $noi = $nguoi->activeUnit();
        $coViTri = $noi?->latitude !== null && $noi->longitude !== null;

        $cuaHang = DB::table('ton_kho')
            ->join('org_units', 'org_units.id', '=', 'ton_kho.don_vi_id')
            ->where('ton_kho.bien_the_id', $bienTheId)
            ->where('org_units.type', OrgUnitType::Store->value)
            ->where('org_units.is_active', true)
            // Chi cua hang cung nuoc; dung o don vi goc (khong co nuoc) thi thay ca.
            ->when($noi?->quoc_gia_id, fn (Builder $q, int $nuoc) => $q->where('org_units.quoc_gia_id', $nuoc))
            ->get(['org_units.id', 'org_units.name', 'org_units.address', 'org_units.phone', 'org_units.latitude', 'org_units.longitude', 'ton_kho.so_luong']);
        // Con ban duoc: tru hang dang giu cho don truc tuyen (the KHO-19).
        $giu = GiuHang::theo($cuaHang->pluck('id')->all(), [$bienTheId]);
        $cuaHang = $cuaHang
            ->map(fn (\stdClass $c): array => [
                'ten' => (string) $c->name,
                'dia_chi' => $c->address === null ? null : (string) $c->address,
                'dien_thoai' => $c->phone === null ? null : (string) $c->phone,
                'so_con' => (int) $c->so_luong - ($giu[(int) $c->id][$bienTheId] ?? 0),
                'km' => $coViTri ? TienIch::kmGiua($noi->latitude, $noi->longitude, $c) : null,
                'la_noi_dang_lam' => (int) $c->id === $noi?->id,
            ])
            ->filter(fn (array $c): bool => $c['so_con'] > 0)
            // Gan truoc, khong tinh duoc khoang cach thi xep cuoi theo ten.
            ->sortBy([fn (array $a, array $b): int => [$a['km'] === null, $a['km'], $a['ten']] <=> [$b['km'] === null, $b['km'], $b['ten']]])
            ->all();

        return ['xep_theo' => $coViTri ? 'khoang_cach' : 'ten', 'cua_hang' => array_values($cuaHang)];
    }

    private static function matHang(): Builder
    {
        return DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->select(['bien_the.id', 'bien_the.ma_hang', 'bien_the.ma_vach', 'bien_the.thuoc_tinh_1', 'bien_the.thuoc_tinh_2', 'san_pham.ten', 'san_pham.dang_hoat_dong as sp_ban', 'bien_the.dang_hoat_dong as bt_ban']);
    }

    /** Dang lam viec va co phan cong, nhu dieu kien vao trang quan tri; khach va nhan vien da khoa bi chan. */
    private static function chiNhanVien(User $nguoi): void
    {
        if (! $nguoi->is_active || ! $nguoi->assignments()->exists()) {
            throw new AuthorizationException('Chỉ nhân viên đang làm việc mới tra cứu được.');
        }
    }
}
