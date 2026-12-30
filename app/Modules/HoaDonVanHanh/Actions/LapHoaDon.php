<?php

namespace App\Modules\HoaDonVanHanh\Actions;

use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Jobs\GuiHoaDon;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\HoaDonVanHanh\Support\DongHoaDon;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDon;
use App\Modules\HoaDonVanHanh\Support\KetQuaHoaDon;
use App\Modules\HoaDonVanHanh\Support\NguoiMuaHoaDon;
use App\Modules\HoaDonVanHanh\Support\TrangThaiHoaDon;
use App\Modules\HoaDonVanHanh\Support\YeuCauHoaDon;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lap va gui hoa don dien tu cua don ban (HD-02), dieu chinh khi tra, huy (HD-03).
 */
class LapHoaDon
{
    /** Quyen xem hoa don chua gui duoc va gui lai. */
    public const QUYEN = 'XuLy:HoaDon';

    public const KHONG_DUNG = 'Hóa đơn điện tử không dùng ở nước này.';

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
        if (! DonHang::query()->findOrFail($donHangId)->donVi->batMoDun('hoa_don_dien_tu')) {
            throw ValidationException::withMessages(['nguoi_mua.ten' => self::KHONG_DUNG]);
        }

        HoaDonDienTu::query()->firstOrNew(['don_hang_id' => $donHangId, 'loai' => 'goc'])->forceFill($this->kiemNguoiMua($nguoiMua))->save();
    }

    /**
     * Sua nguoi mua cua hoa don bi loi hoac bi tu choi, ghi nhat ky, roi dua vao hang doi gui lai.
     *
     * @param  array<array-key, mixed>  $nhap  ten, ma_so_thue, dia_chi, email
     *
     * @throws AuthorizationException khong co quyen hoac ngoai pham vi don vi
     * @throws ValidationException du lieu sai, hoa don da phat hanh hay dang gui
     */
    public function suaNguoiMua(User $nguoi, int $hoaDonId, array $nhap): void
    {
        if (! $nguoi->can(self::QUYEN) || ! $this->trongPhamVi($nguoi)->whereKey($hoaDonId)->exists()) {
            throw new AuthorizationException;
        }
        $moi = $this->kiemNguoiMua(array_map(fn (mixed $v): mixed => is_string($v) ? (trim($v) ?: null) : $v, $nhap));

        // Cung khoa voi gui(): khong sua giua luc dang gui.
        $khoa = Cache::lock('hoa-don-dien-tu:'.$hoaDonId, 120);
        if (! $khoa->get()) {
            throw ValidationException::withMessages(['hoa_don' => 'Hóa đơn này đang được gửi, thử lại sau.']);
        }

        try {
            $hoaDon = HoaDonDienTu::query()->with('donHang')->findOrFail($hoaDonId);
            // Dong dieu chinh lay nguoi mua cua hoa don goc, khong sua rieng.
            if ($hoaDon->trang_thai !== 'loi' || $hoaDon->loai !== 'goc') {
                throw ValidationException::withMessages(['hoa_don' => 'Chỉ sửa được hóa đơn đang lỗi, chưa phát hành.']);
            }

            // Lan gui truoc co the da phat hanh ma mat cau tra loi: khi do khong duoc sua.
            try {
                $daCo = app(DuongTruyenHoaDon::class)->tra($hoaDon->donHang->ma());
            } catch (Throwable $loi) {
                report($loi);
                throw ValidationException::withMessages(['hoa_don' => 'Chưa hỏi được bên truyền hóa đơn, thử lại sau.']);
            }
            if ($daCo?->trangThai === TrangThaiHoaDon::ThanhCong) {
                throw ValidationException::withMessages(['hoa_don' => 'Hóa đơn đã phát hành ở bên truyền, không sửa được. Bấm "Gửi lại" để lấy số.']);
            }

            DB::transaction(function () use ($nguoi, $hoaDon, $moi): void {
                $cu = $hoaDon->only(array_keys($moi));
                $hoaDon->forceFill($moi + ['trang_thai' => 'cho_gui', 'loi' => null])->save();
                activity()->performedOn($hoaDon)->causedBy($nguoi)->event('sua_nguoi_mua')
                    ->withProperties(['cu' => $cu, 'moi' => $moi])->log('Sửa người mua trên hóa đơn điện tử');
            });
        } finally {
            $khoa->release();
        }

        // Sau khi nha khoa. Hang doi hong thi lich cuoi ngay gui not.
        rescue(fn () => GuiHoaDon::dispatch($hoaDonId));
    }

    /**
     * Hoa don cua cac don vi nguoi nay thay duoc.
     *
     * @return Builder<HoaDonDienTu>
     */
    public function trongPhamVi(User $nguoi): Builder
    {
        return HoaDonDienTu::query()
            ->whereHas('donHang', fn (Builder $q) => $q->whereIn('don_vi_id', OrgUnit::queryVisibleTo($nguoi)->select('id')));
    }

    /**
     * Quy tac nguoi mua dung chung cho luc ban va luc sua.
     *
     * @param  array<array-key, mixed>  $nguoiMua  da cat khoang trang
     * @return array<string, string|null> theo ten cot
     *
     * @throws ValidationException
     */
    private function kiemNguoiMua(array $nguoiMua): array
    {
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

        return [
            'ten_nguoi_mua' => $sach['ten'] ?? null,
            'ma_so_thue' => $sach['ma_so_thue'] ?? null,
            'dia_chi_nguoi_mua' => $sach['dia_chi'] ?? null,
            'email_nguoi_mua' => $sach['email'] ?? null,
        ];
    }

    /**
     * Gui (hoac gui lai) mot hoa don; goi bao nhieu lan cung chi ra mot hoa don. Loi ghi vao dong, khong nem ra.
     * Dong dieu chinh ma hoa don goc chua phat hanh thi gui goc truoc (phan tra, huy gop vao goc).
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
            if ($hoaDon === null || in_array($hoaDon->trang_thai, ['da_gui', 'bo'], true)) {
                return $hoaDon;
            }
            // Cho chan cuoi truoc khi gui di: moi duong (hang doi, lich, nut bam) deu qua day.
            if (! $hoaDon->donHang->donVi->batMoDun('hoa_don_dien_tu')) {
                $hoaDon->forceFill(['trang_thai' => 'bo', 'loi' => self::KHONG_DUNG])->save();

                return $hoaDon;
            }

            $truoc = null;
            if ($hoaDon->loai !== 'goc') {
                $goc = $hoaDon->hoaDonGoc()->firstOrFail();
                if ($goc->trang_thai !== 'da_gui') {
                    $this->gui($goc->id);
                    $goc->refresh();
                }
                // Goc bi bo, hoac lan gui goc vua roi da gop phan nay.
                if ($goc->trang_thai === 'bo') {
                    $hoaDon->newQuery()->whereKey($hoaDonId)->update(['trang_thai' => 'bo', 'loi' => null]);
                }
                if ($hoaDon->refresh()->trang_thai === 'bo') {
                    return $hoaDon;
                }
                $truoc = $goc->trang_thai === 'da_gui' ? $this->hoaDonBiDieuChinh($hoaDon, $goc) : null;
                if ($truoc === null) {
                    $hoaDon->forceFill(['loi' => 'Chờ hóa đơn trước đó phát hành.'])->save();

                    return $hoaDon;
                }
            }

            try {
                // Tra truoc: lan gui truoc co the da toi noi ma mat cau tra loi.
                $duongTruyen = app(DuongTruyenHoaDon::class);
                if ($truoc === null) {
                    $ketQua = $duongTruyen->tra($hoaDon->donHang->ma()) ?? $this->guiGoc($hoaDon);
                } else {
                    $yeuCau = $this->yeuCauDieuChinh($hoaDon, $truoc);
                    $so = (string) $truoc->so_hoa_don;
                    $ketQua = $duongTruyen->tra($yeuCau->maDon) ?? ($hoaDon->loai === 'thay_the'
                        ? $duongTruyen->thayThe($so, $yeuCau)
                        : $duongTruyen->dieuChinh($so, $yeuCau));
                }
                if ($ketQua === null) {
                    $hoaDon->forceFill(['trang_thai' => 'bo', 'loi' => null])->save();

                    return $hoaDon;
                }
                $duocGui = $ketQua->trangThai === TrangThaiHoaDon::ThanhCong;
                $hoaDon->forceFill([
                    'trang_thai' => $duocGui ? 'da_gui' : 'loi',
                    'ky_hieu' => $ketQua->kyHieu,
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
        // Theo id: hoa don goc va lan dieu chinh truoc duoc gui truoc.
        foreach (HoaDonDienTu::query()->whereIn('trang_thai', ['cho_gui', 'loi'])->lazyById() as $hoaDon) {
            $duoc += (int) ($this->gui($hoaDon->id)?->trang_thai === 'da_gui');
        }

        return $duoc;
    }

    /**
     * Hoa don goc chua phat hanh: tra, huy truoc do duoc gop vao (sua hoa don goc). Khong con mon nao
     * thi tra null: bo hoa don, khong gui.
     */
    private function guiGoc(HoaDonDienTu $goc): ?KetQuaHoaDon
    {
        $con = HoaDonDienTu::query()->where('hoa_don_goc_id', $goc->id);
        // Danh dau truoc khi goi: mat cau tra loi thi lan sau tra() thay, phan da gop khong bi dieu chinh lai.
        (clone $con)->update(['trang_thai' => 'bo', 'loi' => null]);
        $gop = array_values(array_map(intval(...), $con->where('trang_thai', 'bo')->pluck('don_hang_id')->all()));

        [$dong, $tong] = $this->conLai($goc->donHang, $gop);
        if ($dong === [] && $gop !== []) {
            return null;
        }

        return app(DuongTruyenHoaDon::class)->gui(new YeuCauHoaDon($goc->donHang->ma(), $this->nguoiMua($goc), $dong, $tong));
    }

    /**
     * Hoa don ma dong nay tro toi khi gui: dieu chinh luon tro ve goc; thay the tro ve lan thay the gan
     * nhat, con lan truoc chua gui thi tra null de cho.
     */
    private function hoaDonBiDieuChinh(HoaDonDienTu $hoaDon, HoaDonDienTu $goc): ?HoaDonDienTu
    {
        if ($hoaDon->loai !== 'thay_the') {
            return $goc;
        }
        $truoc = HoaDonDienTu::query()->where('hoa_don_goc_id', $goc->id)->where('id', '<', $hoaDon->id)->where('trang_thai', '!=', 'bo');
        if ((clone $truoc)->where('trang_thai', '!=', 'da_gui')->exists()) {
            return null;
        }

        return $truoc->orderByDesc('id')->first() ?? $goc;
    }

    private function yeuCauDieuChinh(HoaDonDienTu $hoaDon, HoaDonDienTu $truoc): YeuCauHoaDon
    {
        $goc = $hoaDon->hoaDonGoc()->with('donHang.chiTiet')->firstOrFail();
        $don = $hoaDon->donHang;
        $huy = $don->id === $goc->don_hang_id;

        if ($hoaDon->loai === 'thay_the') {
            // Noi dung dung sau lan nay: goc tru moi lan tra, huy tinh den dong nay.
            [$dong, $tong] = $this->conLai($goc->donHang, array_values(array_map(intval(...), HoaDonDienTu::query()
                ->where('hoa_don_goc_id', $goc->id)->where('id', '<=', $hoaDon->id)->pluck('don_hang_id')->all())));
        } else {
            $dau = $huy ? -1 : 1;
            $dong = array_values($don->chiTiet->map(fn (ChiTietDonHang $d): DongHoaDon => $this->dong($d, $dau * $d->so_luong))->all());
            $tong = $dau * (int) $don->tong_tien;
        }

        return new YeuCauHoaDon(
            // Huy don dung chung don voi hoa don goc nen can ma rieng.
            maDon: $huy ? $don->ma().'-HUY' : $don->ma(),
            nguoiMua: $this->nguoiMua($goc),
            dong: $dong,
            tongTien: $tong,
            kyHieuGoc: $truoc->ky_hieu,
            ngayGoc: $truoc->gui_luc,
        );
    }

    /**
     * Phan con lai cua don ban sau cac lan tra ($donId la don tra) va huy ($donId co chinh don ban).
     *
     * @param  list<int>  $donId
     * @return array{list<DongHoaDon>, int}
     */
    private function conLai(DonHang $don, array $donId): array
    {
        if (in_array($don->id, $donId, true)) {
            return [[], 0];
        }
        $tra = ChiTietDonHang::query()->whereIn('don_hang_id', $donId)->get()->groupBy('dong_goc_id')
            ->map(fn ($d): int => (int) $d->sum('so_luong'));
        $dong = [];
        foreach ($don->chiTiet as $d) {
            $soLuong = $d->so_luong + (int) ($tra[$d->id] ?? 0);
            if ($soLuong !== 0) {
                $dong[] = $this->dong($d, $soLuong);
            }
        }

        return [$dong, (int) $don->tong_tien + (int) DonHang::query()->whereIn('id', $donId)->sum('tong_tien')];
    }

    private function dong(ChiTietDonHang $d, int $soLuong): DongHoaDon
    {
        return new DongHoaDon(
            tenHang: $d->ten_hang,
            soLuong: $soLuong,
            donGia: (int) $d->don_gia,
            thueSuat: (string) $d->getAttribute('thue_suat'),
        );
    }

    private function nguoiMua(HoaDonDienTu $goc): NguoiMuaHoaDon
    {
        return new NguoiMuaHoaDon(
            ten: $goc->ten_nguoi_mua ?? ($goc->donHang->getAttribute('ten_nguoi_nhan') ?: 'Khách lẻ'),
            maSoThue: $goc->ma_so_thue,
            diaChi: $goc->dia_chi_nguoi_mua,
            email: $goc->email_nguoi_mua,
        );
    }
}
