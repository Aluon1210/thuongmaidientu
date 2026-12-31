<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Modules\Nen\Support\TienIch;
use Illuminate\Support\Facades\Auth;

/**
 * Gio hang luu trong phien: [bien_the_id => so_luong] (thiet ke: mua-hang-va-tai-khoan-khach).
 */
final class GioHang
{
    public const TOI_DA_MOI_MON = 10;

    public const TOI_DA_DONG = 20;

    public const NGUNG_BAN = 'Món này vừa ngừng bán';

    private const KHOA = 'gio_hang';

    /**
     * @return array<int, int>
     */
    public static function lay(): array
    {
        return session(self::KHOA, []);
    }

    /** Them mot don vi; null khi them duoc, khong thi tra cau noi dung mot ly do. */
    public static function them(int $bienTheId): ?string
    {
        // Ngung ban xet truoc: mon do co giam so luong cung khong them lai duoc.
        $gia = DanhMucWeb::bienTheDangBan(giuChuaCoGia: true)->where('bien_the.id', $bienTheId)->first();
        if ($gia === null) {
            return self::NGUNG_BAN;
        }
        if ($gia->gia_ban === null) {
            return self::chuaBan();
        }
        $soLuong = self::lay()[$bienTheId] ?? 0;
        if ($soLuong >= self::TOI_DA_MOI_MON) {
            return 'Mỗi món tối đa '.self::TOI_DA_MOI_MON.' chiếc';
        }
        if ($soLuong === 0 && count(self::lay()) >= self::TOI_DA_DONG) {
            return 'Giỏ tối đa '.self::TOI_DA_DONG.' món';
        }
        session([self::KHOA => [$bienTheId => $soLuong + 1] + self::lay()]);

        return null;
    }

    /** Doi so luong cua mon da co trong gio; 0 la bo mon do. */
    public static function dat(int $bienTheId, int $soLuong): void
    {
        $gio = self::lay();
        if (! isset($gio[$bienTheId])) {
            return;
        }
        if ($soLuong < 1) {
            unset($gio[$bienTheId]);
        } else {
            $gio[$bienTheId] = min($soLuong, self::TOI_DA_MOI_MON);
        }
        session([self::KHOA => $gio]);
    }

    /** Mon dang ban o nuoc khac nhung chua co gia o nuoc khach dang chon. */
    public static function chuaBan(): string
    {
        return 'Chưa bán ở '.NuocWeb::ten();
    }

    public static function xoaHet(): void
    {
        session()->forget(self::KHOA);
    }

    public static function tongSoLuong(): int
    {
        return array_sum(self::lay());
    }

    /**
     * Cac dong de hien, theo gia hien tai o nuoc dang chon. Mon khong con ban bi bo khoi gio va dem vao "boDi".
     * Mon chua ban o nuoc nay (doi nuoc khi gio co hang) van giu, gia null, dem vao "chuaBan" va khong tinh vao tong.
     *
     * @return array{dong: list<array{id: int, ten: string, gia: int|null, so_luong: int, giaQua: int|null, tien: int, quaHetHan: bool}>, tong: int, boDi: int, chuaBan: int}
     */
    public static function chiTiet(): array
    {
        $gio = self::lay();
        $bienThe = DanhMucWeb::bienTheDangBan(giuChuaCoGia: true)->whereIn('bien_the.id', array_keys($gio))->get()->keyBy('id');
        $dong = [];
        $boDi = 0;
        $qua = QuaNamMoi::chuaDung(Auth::user());
        $hetHan = QuaNamMoi::hetHan(Auth::user());

        foreach ($gio as $id => $soLuong) {
            $b = $bienThe->get($id);
            if ($b === null) {
                self::dat($id, 0);
                $boDi++;

                continue;
            }
            $gia = $b->gia_ban === null ? null : (int) $b->gia_ban;
            $giaQua = $gia !== null && isset($qua[$id]) ? QuaNamMoi::gia($gia) : null;
            $dong[] = ['id' => $id, 'ten' => TienIch::tenBienThe($b), 'gia' => $gia, 'so_luong' => $soLuong, 'giaQua' => $giaQua,
                'tien' => (int) $gia * $soLuong - ($giaQua === null ? 0 : $gia - $giaQua), 'quaHetHan' => in_array($id, $hetHan, true)];
        }

        return [
            'dong' => $dong,
            'tong' => array_sum(array_column($dong, 'tien')),
            'boDi' => $boDi,
            'chuaBan' => count(array_filter($dong, fn (array $d): bool => $d['gia'] === null)),
        ];
    }
}
