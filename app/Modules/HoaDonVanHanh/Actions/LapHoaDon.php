<?php

namespace App\Modules\HoaDonVanHanh\Actions;

use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\HoaDonVanHanh\Support\DongHoaDon;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDon;
use App\Modules\HoaDonVanHanh\Support\NguoiMuaHoaDon;
use App\Modules\HoaDonVanHanh\Support\TrangThaiHoaDon;
use App\Modules\HoaDonVanHanh\Support\YeuCauHoaDon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lap va gui hoa don dien tu cua don ban (the HD-02).
 */
class LapHoaDon
{
    /** Quyen xem hoa don chua gui duoc va gui lai. */
    public const QUYEN = 'XuLy:HoaDon';

    /**
     * Goi trong giao dich ban, truoc khi phat DonHoanThanh. Bo trong het thi khong ghi gi.
     * Khoa loi trung ten o nhap o hop thu tien (nguoi_mua.*).
     *
     * @param  array<array-key, mixed>  $nhap  ten, ma_so_thue, dia_chi, email
     *
     * @throws ValidationException
     */
    public function ghiNguoiMua(int $donHangId, array $nhap): void
    {
        $nguoiMua = array_map(fn (mixed $v): mixed => is_string($v) ? (trim($v) ?: null) : $v, $nhap);
        if (array_filter($nguoiMua) === []) {
            return;
        }

        $sach = Validator::make(['nguoi_mua' => $nguoiMua], [
            'nguoi_mua.ten' => ['nullable', 'string', 'max:255'],
            // 10 so, 10 so kem chi nhanh 3 so, hoac 12 so can cuoc.
            'nguoi_mua.ma_so_thue' => ['nullable', 'string', 'regex:/^(\d{10}(-?\d{3})?|\d{12})$/'],
            'nguoi_mua.dia_chi' => ['nullable', 'string', 'max:255'],
            'nguoi_mua.email' => ['nullable', 'string', 'email', 'max:255'],
        ], [
            'nguoi_mua.ma_so_thue.regex' => 'Mã số thuế gồm 10, 12 hoặc 13 chữ số.',
            'nguoi_mua.email.email' => 'Email người mua không đúng dạng.',
            'max' => 'Tối đa :max ký tự.',
        ])->validate()['nguoi_mua'];

        HoaDonDienTu::query()->firstOrNew(['don_hang_id' => $donHangId])->forceFill([
            'ten_nguoi_mua' => $sach['ten'] ?? null,
            'ma_so_thue' => $sach['ma_so_thue'] ?? null,
            'dia_chi_nguoi_mua' => $sach['dia_chi'] ?? null,
            'email_nguoi_mua' => $sach['email'] ?? null,
        ])->save();
    }

    /**
     * Gui (hoac gui lai) mot hoa don; goi bao nhieu lan cung chi ra mot hoa don. Loi ghi vao dong, khong nem ra.
     */
    public function gui(int $hoaDonId): ?HoaDonDienTu
    {
        // Lop khac dang gui hoa don nay thi thoi.
        $khoa = Cache::lock('hoa-don-dien-tu:'.$hoaDonId, 120);
        if (! $khoa->get()) {
            return null;
        }

        try {
            $hoaDon = HoaDonDienTu::query()->with('donHang.chiTiet')->find($hoaDonId);
            if ($hoaDon === null || $hoaDon->trang_thai === 'da_gui') {
                return $hoaDon;
            }

            try {
                // Tra truoc: lan gui truoc co the da toi noi ma mat cau tra loi.
                $duongTruyen = app(DuongTruyenHoaDon::class);
                $yeuCau = $this->yeuCau($hoaDon);
                $ketQua = $duongTruyen->tra($yeuCau->maDon) ?? $duongTruyen->gui($yeuCau);
                $duocGui = $ketQua->trangThai === TrangThaiHoaDon::ThanhCong;
                $hoaDon->forceFill([
                    'trang_thai' => $duocGui ? 'da_gui' : 'loi',
                    'so_hoa_don' => $ketQua->soHoaDon,
                    'ma_tra_cuu' => $ketQua->maTraCuu,
                    'loi' => $duocGui ? null : Str::limit((string) $ketQua->loi, 490),
                    'gui_luc' => $duocGui ? now() : null,
                ]);
            } catch (Throwable $loi) {
                report($loi);
                $hoaDon->forceFill(['trang_thai' => 'loi', 'loi' => Str::limit($loi->getMessage(), 490)]);
            }
            $hoaDon->so_lan_gui++;
            $hoaDon->save();

            return $hoaDon;
        } finally {
            $khoa->release();
        }
    }

    /** Gui not moi hoa don con sot (lich cuoi ngay). Tra ve so hoa don gui duoc. */
    public function guiSot(): int
    {
        $duoc = 0;
        foreach (HoaDonDienTu::query()->where('trang_thai', '!=', 'da_gui')->lazyById() as $hoaDon) {
            $duoc += (int) ($this->gui($hoaDon->id)?->trang_thai === 'da_gui');
        }

        return $duoc;
    }

    private function yeuCau(HoaDonDienTu $hoaDon): YeuCauHoaDon
    {
        $don = $hoaDon->donHang;

        return new YeuCauHoaDon(
            maDon: $don->ma(),
            nguoiMua: new NguoiMuaHoaDon(
                ten: $hoaDon->ten_nguoi_mua ?? ($don->getAttribute('ten_nguoi_nhan') ?: 'Khách lẻ'),
                maSoThue: $hoaDon->ma_so_thue,
                diaChi: $hoaDon->dia_chi_nguoi_mua,
                email: $hoaDon->email_nguoi_mua,
            ),
            dong: array_values($don->chiTiet->map(fn (ChiTietDonHang $d): DongHoaDon => new DongHoaDon(
                tenHang: $d->ten_hang,
                soLuong: $d->so_luong,
                donGia: (int) $d->don_gia,
                thueSuat: (string) $d->getAttribute('thue_suat'),
            ))->all()),
            tongTien: (int) $don->tong_tien,
        );
    }
}
