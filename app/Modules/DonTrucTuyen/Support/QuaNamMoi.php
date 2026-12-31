<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Luat cua ba mon qua nam moi (OpenSpec tong-ket-nam-2026). Gio hang va dat hang cung doc o day nen gia khong lech.
 * Gia qua = mot nua gia HIEN TAI, lam tron len, cho MOT chiec cua moi phien ban da boc.
 */
final class QuaNamMoi
{
    public const SO_HOP = 3;

    public const HAU_TO = ' (quà năm mới, giảm 50%)';

    /** Don o cac trang thai nay khong giu mon qua: khach dung lai duoc. */
    private const DON_HONG = ['da_huy', 'giao_that_bai', 'het_han'];

    public static function gia(int $gia): int
    {
        return intdiv($gia + 1, 2);
    }

    /** Nuoc khach dang chon co bat qua va trang web dang nhan don. */
    public static function nuocCoQua(): bool
    {
        return in_array('qua_nam_moi', (array) config('quoc-gia.'.NuocWeb::ma().'.mo_dun', []), true);
    }

    /** Phan qua tren trang Recap co duoc hien khong (chua ke cong tac: hop da mo van xem duoc khi tat). */
    public static function hien(): bool
    {
        return TongKetNam::dangMo() && BusinessSettings::dangNhanDon() && self::nuocCoQua();
    }

    public static function duDieuKien(User $khach): bool
    {
        return TongKetNam::donXong($khach)->exists();
    }

    public static function cua(User $khach): Builder
    {
        return DB::table('qua_nam_moi')->where('nam', TongKetNam::nam())->where('tai_khoan_id', $khach->id);
    }

    /**
     * Phien ban duoc tinh gia qua luc nay: [bien_the_id => id dong qua]. Rong khi ngoai mua hay nuoc khong co qua.
     * $khoa: khoa dong trong giao dich dat hang de hai don khong cung dung mot mon.
     *
     * @return array<int, int>
     */
    public static function chuaDung(?User $khach, bool $khoa = false): array
    {
        if ($khach === null || ! TongKetNam::dangMo() || ! self::nuocCoQua()) {
            return [];
        }

        return self::chuaGanDon($khach)->when($khoa, fn (Builder $q) => $q->lockForUpdate())
            ->pluck('id', 'bien_the_id')->all();
    }

    /**
     * Mon qua chua dung khi mua da qua: gio hang bao cho khach biet vi sao gia tro lai binh thuong.
     *
     * @return list<int> bien_the_id
     */
    public static function hetHan(?User $khach): array
    {
        if ($khach === null || TongKetNam::dangMo() || ! self::nuocCoQua()) {
            return [];
        }

        return array_values(self::chuaGanDon($khach)->pluck('bien_the_id')->map(fn ($id): int => (int) $id)->all());
    }

    private static function chuaGanDon(User $khach): Builder
    {
        return self::cua($khach)->where(fn (Builder $q) => $q->whereNull('don_hang_id')
            ->orWhereIn('don_hang_id', DB::table('don_hang')->whereIn('trang_thai', self::DON_HONG)->select('id')));
    }

    /**
     * Mon qua chua dung theo san pham, cho the san pham va trang san pham: mot truy van.
     *
     * @return array<string, array{id: int, ten: string, gia: int}> khoa la duong dan san pham
     */
    public static function theoSanPham(?User $khach): array
    {
        $qua = self::chuaDung($khach);
        if ($qua === []) {
            return [];
        }

        return DanhMucWeb::bienTheDangBan()->whereIn('bien_the.id', array_keys($qua))->get()
            ->mapWithKeys(fn (\stdClass $b): array => [$b->duong_dan => [
                'id' => (int) $b->id,
                'ten' => implode(' / ', array_filter([$b->thuoc_tinh_1, $b->thuoc_tinh_2])),
                'gia' => self::gia((int) $b->gia_ban),
            ]])->all();
    }

    /**
     * Cua hang giao duoc toi noi khach dang chon.
     *
     * @return list<int>
     */
    public static function cuaHangGiao(): array
    {
        $noi = NoiGiao::lay();
        $cuaHang = DanhMucWeb::khung()['cuaHang'];

        return array_values(array_filter(array_keys($cuaHang), fn (int $id): bool => DanhMucWeb::giaoDuoc(
            DanhMucWeb::ganNhat($noi['vi_do'], $noi['kinh_do'], [$id], $cuaHang))));
    }

    /**
     * Ba hop cua khach: null = chua mo. 'trangThai': ban (them vao gio duoc), het (tam het hang), dung (da nam trong don).
     *
     * @return array<int, array{id: int, ten: string, bienThe: string, anh: string|null, gia: int, giaQua: int, trangThai: string, don: int|null}|null>
     */
    public static function hop(User $khach): array
    {
        $dong = self::cua($khach)->get()->keyBy('so_hop');
        $hop = array_fill(1, self::SO_HOP, null);
        if ($dong->isEmpty()) {
            return $hop;
        }

        $id = array_values($dong->pluck('bien_the_id')->map(fn ($i): int => (int) $i)->all());
        $bienThe = DanhMucWeb::bienTheDangBan()->whereIn('bien_the.id', $id)->get()->keyBy('id');
        $cuaHang = self::cuaHangGiao();
        $con = GiuHang::conHang(DB::table('ton_kho'), $cuaHang)->whereIn('ton_kho.don_vi_id', $cuaHang)
            ->whereIn('ton_kho.bien_the_id', $id)->pluck('ton_kho.bien_the_id')->flip();
        $chuaDung = self::chuaGanDon($khach)->pluck('id')->flip();
        $anh = DanhMucWeb::anhBienThe($id);

        foreach ($dong as $so => $d) {
            $b = $bienThe->get($d->bien_the_id);
            $dung = ! $chuaDung->has($d->id);
            // Mon ngung ban thi khong con gia: van giu dong, hop hien nhu tam het.
            $ten = $b ?? DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
                ->where('bien_the.id', $d->bien_the_id)->first(['san_pham.ten', 'bien_the.thuoc_tinh_1', 'bien_the.thuoc_tinh_2']);
            $gia = (int) ($b->gia_ban ?? 0);
            $hop[(int) $so] = [
                'id' => (int) $d->bien_the_id,
                'ten' => (string) $ten->ten,
                'bienThe' => implode(' / ', array_filter([$ten->thuoc_tinh_1, $ten->thuoc_tinh_2])),
                'anh' => $anh[(int) $d->bien_the_id] ?? null,
                // Da dung: giu dung so tien khach da duoc bot.
                'gia' => $dung ? (int) $d->tien_giam * 2 : $gia,
                'giaQua' => $dung ? (int) $d->tien_giam : self::gia($gia),
                'trangThai' => $dung ? 'dung' : ($b !== null && $con->has($d->bien_the_id) ? 'ban' : 'het'),
                'don' => $dung ? (int) $d->don_hang_id : null,
            ];
        }

        return $hop;
    }

    /**
     * So lieu cho trang Cai dat: hop da mo, qua da dung, tong tien da bot.
     *
     * @return array{mo: int, dung: int, giam: int}
     */
    public static function thongKe(): array
    {
        $tatCa = DB::table('qua_nam_moi')->where('nam', TongKetNam::nam());
        $dung = (clone $tatCa)->whereNotNull('don_hang_id')
            ->whereNotIn('don_hang_id', DB::table('don_hang')->whereIn('trang_thai', self::DON_HONG)->select('id'));

        return ['mo' => $tatCa->count(), 'dung' => (clone $dung)->count(), 'giam' => (int) $dung->sum('tien_giam')];
    }
}
