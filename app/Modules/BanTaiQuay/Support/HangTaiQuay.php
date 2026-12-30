<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Models\GiaBanTheoNuoc;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hang cho man hinh ban tai quay (the QUAY-02): chi doc, theo cua hang dang lam viec, khong co gia von.
 * Loi ve hang tra trong ket qua chu khong nem, de gio tren man hinh khong mat. Tru ton, tao don la QUAY-03.
 */
class HangTaiQuay
{
    public const TOI_DA_TEN = 20;

    public const TOI_DA_DONG = 200;

    /**
     * Khop dung ma vach, roi dung ma hang.
     *
     * @return array{hang: array{bien_the_id: int, ten: string, ma_hang: string, ma_vach: string|null, gia: int|null, so_con: int, dang_giu: int}|null, loi: string|null}
     *
     * @throws AuthorizationException
     */
    public static function quet(User $nguoi, string $ma): array
    {
        $donVi = self::cuaHang($nguoi);
        $ma = trim($ma);
        $d = $ma === '' ? null : (self::matHang($donVi)->where('bien_the.ma_vach', $ma)->first()
            ?? self::matHang($donVi)->where('bien_the.ma_hang', $ma)->first());
        if ($d !== null) {
            self::ganDangGiu($donVi, collect([$d]));
        }

        $loi = match (true) {
            $d === null => "Không tìm thấy mã \"{$ma}\".",
            default => self::loi($d, 1),
        };

        return ['hang' => $loi === null && $d !== null ? self::hang($d) : null, 'loi' => $loi];
    }

    /**
     * Mat hang cua hang ban duoc co ten chua tu khoa, ke ca mon da het (so_con 0) de thu ngan biet.
     *
     * @return list<array{bien_the_id: int, ten: string, ma_hang: string, ma_vach: string|null, gia: int|null, so_con: int, dang_giu: int}>
     *
     * @throws AuthorizationException
     */
    public static function timTen(User $nguoi, string $tuKhoa): array
    {
        $donVi = self::cuaHang($nguoi);
        $tuKhoa = trim($tuKhoa);

        if ($tuKhoa === '' || mb_strlen($tuKhoa) > 255) {
            return [];
        }

        return array_values(self::ganDangGiu($donVi, self::matHang($donVi)
            ->where('san_pham.ten', 'like', "%{$tuKhoa}%")
            ->where('san_pham.dang_hoat_dong', true)
            ->where('bien_the.dang_hoat_dong', true)
            ->whereNotNull('ton_kho.id')
            ->orderBy('san_pham.ten')->orderBy('bien_the.id')
            ->limit(self::TOI_DA_TEN)
            ->get())
            ->map(self::hang(...))
            ->all());
    }

    /**
     * Doc lai gia va so con cua ca gio. Chi nhan ma bien the va so luong: gia do may chu quyet.
     *
     * @param  array<int|string, mixed>  $gio  [bien_the_id => so_luong]
     * @return array{dong: list<array{bien_the_id: int, ten: string, ma_hang: string, gia: int|null, so_luong: int, so_con: int, thanh_tien: int, loi: string|null, con_ban: bool, bao_hanh: int, thue_suat: string}>, tong: int, hop_le: bool}
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public static function gio(User $nguoi, array $gio): array
    {
        $donVi = self::cuaHang($nguoi);

        if (count($gio) > self::TOI_DA_DONG) {
            throw ValidationException::withMessages(['gio' => 'Một đơn tối đa '.self::TOI_DA_DONG.' mặt hàng.']);
        }

        $hang = self::ganDangGiu($donVi, self::matHang($donVi)->whereIn('bien_the.id', array_map(intval(...), array_keys($gio)))->get())->keyBy('id');
        $dong = [];

        foreach ($gio as $id => $soLuong) {
            $d = $hang->get((int) $id);
            $so = filter_var($soLuong, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10_000]]);
            $loi = match (true) {
                $d === null => 'Mặt hàng không còn trong danh mục.',
                $so === false => 'Số lượng là số nguyên từ 1 đến 10.000.',
                default => self::loi($d, $so),
            };
            $gia = $d?->gia_ban === null ? null : (int) $d->gia_ban;

            $dong[] = [
                'bien_the_id' => (int) $id,
                'ten' => $d === null ? '' : TienIch::tenBienThe($d),
                'ma_hang' => $d === null ? '' : (string) $d->ma_hang,
                'gia' => $gia,
                'so_luong' => (int) $so,
                'so_con' => $d === null ? 0 : self::conBan($d),
                'thanh_tien' => (int) $gia * (int) $so,
                'loi' => $loi,
                'bao_hanh' => (int) ($d->so_thang_bao_hanh ?? 0),
                'thue_suat' => (string) ($d->thue_suat ?? ''),
                // Ngung ban, da xoa hoac cua hang bo chon: man hinh bo khoi gio. Het hang thi van giu.
                'con_ban' => $d !== null && $d->sp_ban && $d->bt_ban && $d->ton_id !== null && $d->gia_ban !== null,
            ];
        }

        return [
            'dong' => $dong,
            'tong' => array_sum(array_column($dong, 'thanh_tien')),
            'hop_le' => $dong !== [] && array_filter(array_column($dong, 'loi')) === [],
        ];
    }

    /** Cau bao khi mon nay khong them duoc $can cai; null la ban duoc. */
    private static function loi(\stdClass $d, int $can): ?string
    {
        $ten = TienIch::tenBienThe($d);

        return match (true) {
            ! ($d->sp_ban && $d->bt_ban) => "{$ten} đã ngừng bán.",
            $d->ton_id === null => "Cửa hàng chưa chọn bán {$ten}.",
            $d->gia_ban === null => "{$ten} chưa có giá ở {$d->ten_nuoc}.",
            self::conBan($d) >= $can => null,
            $d->dang_giu === 0 && self::conBan($d) === 0 => "{$ten} đã hết hàng.",
            $d->dang_giu === 0 => "{$ten} chỉ còn ".self::conBan($d).'.',
            self::conBan($d) === 0 => "{$ten} không còn để bán: tồn ".(int) $d->so_luong.", {$d->dang_giu} đang giữ cho đơn trực tuyến.",
            default => "{$ten} chỉ còn ".self::conBan($d).", {$d->dang_giu} đang giữ cho đơn trực tuyến.",
        };
    }

    private static function conBan(\stdClass $d): int
    {
        return max(0, (int) $d->so_luong - $d->dang_giu);
    }

    /**
     * Gan so dang giu cho don truc tuyen vao tung mat hang.
     *
     * @param  Collection<int, \stdClass>  $hang
     * @return Collection<int, \stdClass>
     */
    private static function ganDangGiu(int $donVi, Collection $hang): Collection
    {
        $giu = GiuHang::theo([$donVi], $hang->pluck('id'))[$donVi] ?? [];

        return $hang->each(fn (\stdClass $d) => $d->dang_giu = $giu[(int) $d->id] ?? 0);
    }

    /** @return array{bien_the_id: int, ten: string, ma_hang: string, ma_vach: string|null, gia: int|null, so_con: int, dang_giu: int} */
    private static function hang(\stdClass $d): array
    {
        return [
            'bien_the_id' => (int) $d->id,
            'ten' => TienIch::tenBienThe($d),
            'ma_hang' => (string) $d->ma_hang,
            'ma_vach' => $d->ma_vach === null ? null : (string) $d->ma_vach,
            'gia' => $d->gia_ban === null ? null : (int) $d->gia_ban,
            'so_con' => self::conBan($d),
            'dang_giu' => $d->dang_giu,
        ];
    }

    /** Ban o quay khong can dang trang web: chi can con kinh doanh va cua hang da chon (co dong ton). */
    private static function matHang(int $donVi): Builder
    {
        $cuaHang = OrgUnit::query()->with('nuoc')->findOrFail($donVi);
        $tenNuoc = $cuaHang->quocGia()['ten'] ?? '';

        return GiaBanTheoNuoc::noi(DB::table('bien_the'), (int) $cuaHang->quoc_gia_id, giuKhiChuaCoGia: true)
            ->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->leftJoin('ton_kho', fn (JoinClause $noi) => $noi->on('ton_kho.bien_the_id', '=', 'bien_the.id')->where('ton_kho.don_vi_id', $donVi))
            ->select(['bien_the.id', 'bien_the.ma_hang', 'bien_the.ma_vach', 'gia_ban_theo_nuoc.gia_ban', 'bien_the.thuoc_tinh_1', 'bien_the.thuoc_tinh_2', 'san_pham.ten',
                'san_pham.dang_hoat_dong as sp_ban', 'bien_the.dang_hoat_dong as bt_ban', 'ton_kho.id as ton_id', 'ton_kho.so_luong', 'san_pham.so_thang_bao_hanh', 'san_pham.thue_suat'])
            ->selectRaw('? as ten_nuoc', [$tenNuoc]);
    }

    /** Cua hang dang lam viec ma nguoi nay duoc ban. */
    private static function cuaHang(User $nguoi): int
    {
        return app(CaLamViec::class)->cuaHangDangLam($nguoi)->id;
    }
}
