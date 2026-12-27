<?php

namespace App\Modules\BaoCao\Actions;

use App\Modules\BaoCao\Models\QuyTacHoaHong;
use App\Modules\BaoCao\Support\KieuHoaHong;
use App\Modules\DonTrucTuyen\Events\DonDaHuy;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ghi hoa hong theo dong don (the BC-08). Chi don tai quay co nguoi ban; don tra lay muc va nguoi ban
 * da chep o dong goc. Moi dong don moi loai mot dong hoa_hong, rang buoc khong trung giu dieu nay
 * nen nghe lai hay tinh bu khong cong them.
 */
class TinhHoaHong
{
    public function handle(DonHoanThanh $suKien): void
    {
        $this->tinh($suKien->donHangId);
    }

    /** Huy don: dao dong ban, cung thang voi luc ban vi BC-01 bo don huy khoi thang do. */
    public function huy(DonDaHuy $suKien): void
    {
        $this->daoDon($suKien->donHangId);
    }

    /** Doi nguoi ban (BC-03): chuyen hoa hong cua don goc va cac don tra cua no. */
    public function doiNguoiBan(DonHang $don): void
    {
        $ids = DonHang::query()->where('don_goc_id', $don->id)->pluck('id')->push($don->id);
        DB::table('hoa_hong')->whereIn('don_hang_id', $ids)->update(['nguoi_ban_id' => $don->nguoi_ban_id, 'updated_at' => now()]);
        $this->tinh($don->id);
    }

    /**
     * Tinh bu don hoan thanh chua co hoa hong (don ban truoc, don tra sau) va dao don da huy con dong ban.
     * Quy tac lay theo ngay hoan thanh cua don. Chay lai khong cong them.
     *
     * @return int so don vua ghi
     */
    public function tinhBu(): int
    {
        $soDon = 0;
        foreach ([false, true] as $laTra) {
            DB::table('don_hang')->where(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh'])
                ->when($laTra, fn ($q) => $q->whereNotNull('don_goc_id'), fn ($q) => $q->whereNull('don_goc_id'))
                ->whereNotExists(fn ($q) => $q->from('hoa_hong')->whereColumn('don_hang_id', 'don_hang.id'))
                ->select('id')
                ->chunkById(200, function ($don) use (&$soDon): void {
                    foreach ($don as $d) {
                        $soDon += DB::transaction(fn (): int => $this->tinh((int) $d->id));
                    }
                });
        }

        $daHuy = DB::table('hoa_hong')->join('don_hang', 'don_hang.id', '=', 'hoa_hong.don_hang_id')
            ->where('don_hang.trang_thai', 'da_huy')->where('loai', 'ban')
            ->whereNotExists(fn ($q) => $q->from('hoa_hong as h')->whereColumn('h.don_hang_id', 'hoa_hong.don_hang_id')->where('h.loai', 'huy_don'))
            ->distinct()->pluck('hoa_hong.don_hang_id');
        foreach ($daHuy as $id) {
            $soDon += $this->daoDon((int) $id);
        }

        return $soDon;
    }

    /** @return int 1 neu vua ghi, 0 neu don khong duoc tinh hoac da tinh */
    private function tinh(int $donHangId): int
    {
        $don = DonHang::query()->with('chiTiet.bienThe.sanPham')->find($donHangId);
        if ($don === null || $don->kenh !== 'tai_quay' || $don->trang_thai !== 'hoan_thanh' || $don->hoan_thanh_luc === null) {
            return 0;
        }
        $gocId = $don->getAttribute('don_goc_id');

        return $gocId === null ? $this->ghiBan($don) : $this->ghiTra($don, (int) $gocId);
    }

    private function ghiBan(DonHang $don): int
    {
        if ($don->nguoi_ban_id === null) {
            return 0;
        }
        $ngay = CarbonImmutable::instance($don->hoan_thanh_luc);
        $coSo = $this->chiaTienThu($don);

        $dong = [];
        foreach ($don->chiTiet as $m) {
            $sanPham = $m->bienThe->sanPham;
            $muc = $sanPham === null ? null : QuyTacHoaHong::mucCho($sanPham, $ngay);
            $soTien = match ($muc?->kieu) {
                KieuHoaHong::SoTien => $muc->muc * $m->so_luong,
                KieuHoaHong::PhanTram => BigInteger::of($coSo[$m->id])->multipliedBy($muc->muc)->dividedBy(10_000, RoundingMode::Down)->toInt(),
                null => 0,
            };
            $dong[] = $this->dong($don, $m, 'ban', (int) $don->nguoi_ban_id, $muc->kieu ?? KieuHoaHong::PhanTram, $muc->muc ?? 0, $m->so_luong, $coSo[$m->id], $soTien, $don->hoan_thanh_luc);
        }

        return (int) (DB::table('hoa_hong')->insertOrIgnore($dong) > 0);
    }

    /**
     * Tru luy ke: hoa hong dong goc x so da tra (ke ca lan nay) / so da ban, lam tron xuong, tru phan da tru.
     * Tra het thi ve dung 0.
     */
    private function ghiTra(DonHang $don, int $gocId): int
    {
        // Don goc va don tra cu hon chua co hoa hong thi tinh truoc, keo tru hai lan khi tinh bu sau.
        $this->tinh($gocId);
        DonHang::query()->where(['don_goc_id' => $gocId, 'trang_thai' => 'hoan_thanh'])->where('id', '<', $don->id)
            ->whereNotExists(fn ($q) => $q->from('hoa_hong')->whereColumn('don_hang_id', 'don_hang.id'))
            ->orderBy('id')->pluck('id')->each(fn (int $id) => $this->tinh($id));
        // Doc co khoa nhu TraHang de thay dong may khac vua ghi.
        $goc = DB::table('hoa_hong')->where(['don_hang_id' => $gocId, 'loai' => 'ban'])->lockForUpdate()->get()->keyBy('chi_tiet_don_hang_id');
        if ($goc->isEmpty()) {
            return 0;
        }
        $coSo = $this->chiaTienThu($don);

        $dong = [];
        foreach ($don->chiTiet as $m) {
            $g = $goc->get($m->getAttribute('dong_goc_id'));
            if ($g === null) {
                continue;
            }
            // Cac don tra truoc don nay cua cung dong goc.
            $cu = DB::table('chi_tiet_don_hang as ct')->leftJoin('hoa_hong as h', fn ($j) => $j->on('h.chi_tiet_don_hang_id', '=', 'ct.id')->where('h.loai', 'tra_hang'))
                ->where('ct.dong_goc_id', $g->chi_tiet_don_hang_id)->where('ct.id', '<', $m->id)
                ->selectRaw('coalesce(sum(ct.so_luong), 0) as so_luong, coalesce(sum(h.so_tien), 0) as so_tien')->lockForUpdate()->first();
            $daTra = -((int) $cu->so_luong + $m->so_luong);
            $tru = BigInteger::of((int) $g->so_tien)->multipliedBy($daTra)->dividedBy((int) $g->so_luong, RoundingMode::Down)->toInt();

            $dong[] = $this->dong($don, $m, 'tra_hang', (int) $g->nguoi_ban_id, KieuHoaHong::from($g->kieu), (int) $g->muc, $m->so_luong, $coSo[$m->id], -$tru - (int) $cu->so_tien, $don->hoan_thanh_luc);
        }

        return (int) ($dong !== [] && DB::table('hoa_hong')->insertOrIgnore($dong) > 0);
    }

    private function daoDon(int $donHangId): int
    {
        $dong = DB::table('hoa_hong')->where(['don_hang_id' => $donHangId, 'loai' => 'ban'])->get()->map(fn (object $h): array => [
            'loai' => 'huy_don',
            'so_luong' => -(int) $h->so_luong,
            'co_so' => -(int) $h->co_so,
            'so_tien' => -(int) $h->so_tien,
            'created_at' => now(),
            'updated_at' => now(),
        ] + array_diff_key((array) $h, ['id' => true]))->all();

        return (int) ($dong !== [] && DB::table('hoa_hong')->insertOrIgnore($dong) > 0);
    }

    /**
     * Chia tong_tien (sau giam gia, tru diem) cho cac dong theo tien hang, chia luy ke nen tong khit.
     * Don tra chia cung cach voi so am.
     *
     * @return array<int, int> id dong => tien
     */
    private function chiaTienThu(DonHang $don): array
    {
        $nang = $don->chiTiet->mapWithKeys(fn (ChiTietDonHang $m): array => [$m->id => abs($m->don_gia * $m->so_luong)]);
        $tong = (int) $nang->sum();
        $thu = abs($don->tong_tien);
        $dau = $don->tong_tien < 0 ? -1 : 1;

        $ketQua = [];
        $luyKe = $truoc = 0;
        foreach ($nang as $id => $n) {
            $luyKe += $n;
            $den = $tong === 0 ? 0 : BigInteger::of($thu)->multipliedBy($luyKe)->dividedBy($tong, RoundingMode::Down)->toInt();
            $ketQua[$id] = $dau * ($den - $truoc);
            $truoc = $den;
        }

        return $ketQua;
    }

    /** @return array<string, mixed> */
    private function dong(DonHang $don, ChiTietDonHang $m, string $loai, int $nguoiBan, KieuHoaHong $kieu, int $muc, int $soLuong, int $coSo, int $soTien, mixed $luc): array
    {
        return [
            'don_hang_id' => $don->id,
            'chi_tiet_don_hang_id' => $m->id,
            'loai' => $loai,
            'nguoi_ban_id' => $nguoiBan,
            'don_vi_id' => $don->don_vi_id,
            'kieu' => $kieu->value,
            'muc' => $muc,
            'so_luong' => $soLuong,
            'co_so' => $coSo,
            'so_tien' => $soTien,
            'ghi_nhan_luc' => $luc,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
