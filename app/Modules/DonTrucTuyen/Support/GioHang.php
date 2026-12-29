<?php

namespace App\Modules\DonTrucTuyen\Support;

use App\Modules\Nen\Support\TienIch;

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
        if (! DanhMucWeb::bienTheDangBan()->where('bien_the.id', $bienTheId)->exists()) {
            return self::NGUNG_BAN;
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

    public static function xoaHet(): void
    {
        session()->forget(self::KHOA);
    }

    public static function tongSoLuong(): int
    {
        return array_sum(self::lay());
    }

    /**
     * Cac dong de hien, theo gia hien tai. Mon khong con ban bi bo khoi gio va dem vao "boDi".
     *
     * @return array{dong: list<array{id: int, ten: string, gia: int, so_luong: int}>, tong: int, boDi: int}
     */
    public static function chiTiet(): array
    {
        $gio = self::lay();
        $bienThe = DanhMucWeb::bienTheDangBan()->whereIn('bien_the.id', array_keys($gio))->get()->keyBy('id');
        $dong = [];
        $boDi = 0;

        foreach ($gio as $id => $soLuong) {
            $b = $bienThe->get($id);
            if ($b === null) {
                self::dat($id, 0);
                $boDi++;

                continue;
            }
            $dong[] = ['id' => $id, 'ten' => TienIch::tenBienThe($b), 'gia' => (int) $b->gia_ban, 'so_luong' => $soLuong];
        }

        return [
            'dong' => $dong,
            'tong' => array_sum(array_map(fn (array $d) => $d['gia'] * $d['so_luong'], $dong)),
            'boDi' => $boDi,
        ];
    }
}
