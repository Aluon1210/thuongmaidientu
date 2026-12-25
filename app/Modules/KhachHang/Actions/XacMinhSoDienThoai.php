<?php

namespace App\Modules\KhachHang\Actions;

use App\Models\User;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use App\Modules\KhachHang\Notifications\MaXacMinhSo;
use App\Modules\Nen\Support\SoDienThoai;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Gan so dien thoai vao tai khoan bang ma 6 so gui qua email (the WEB-07). Lien ket chi duoc ghi o day.
 * Email khong chung minh duoc so la cua khach, nen so da co ho so phai kem ma hoa don: xem duocGan().
 */
class XacMinhSoDienThoai
{
    private const HAN_GIAY = 300;

    private const SAI_TOI_DA = 5;

    /**
     * @throws ValidationException
     */
    public function guiMa(User $user, string $soDienThoai, string $maHoaDon = ''): void
    {
        $so = SoDienThoai::chuanHoa($soDienThoai);
        if (! preg_match(SoDienThoai::DANG, $so)) {
            $this->tuChoi('so', 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.');
        }

        // [khoa => [so lan, trong bao nhieu giay]], tinh rieng theo tai khoan va theo so.
        $gioiHan = [];
        foreach (["tk:{$user->id}", "so:{$so}"] as $doiTuong) {
            $gioiHan["ma-so-phut:{$doiTuong}"] = [1, 60];
            $gioiHan["ma-so-ngay:{$doiTuong}"] = [5, 86400];
        }
        foreach ($gioiHan as $khoa => [$toiDa]) {
            if (RateLimiter::tooManyAttempts($khoa, $toiDa)) {
                $this->tuChoi('so', 'Bạn vừa yêu cầu mã quá nhiều lần. Thử lại sau '.(int) ceil(RateLimiter::availableIn($khoa) / 60).' phút.');
            }
        }
        // Moi lan thu deu tinh vao han muc ngay, ke ca sai hoa don: ma don la so tang dan nen phai chan do.
        $duoc = $this->duocGan($user, $user->email, $so, $maHoaDon);
        foreach ($gioiHan as $khoa => [, $giay]) {
            if ($duoc || $giay === 86400) {
                RateLimiter::hit($khoa, $giay);
            }
        }
        if (! $duoc) {
            $this->tuChoiHoaDon();
        }

        $ma = (string) random_int(100000, 999999);
        Cache::put($this->khoa($user), ['so' => $so, 'ma' => Hash::make($ma), 'email' => $user->email, 'hoa_don' => $maHoaDon], self::HAN_GIAY);
        RateLimiter::clear($this->khoaSai($user));

        try {
            $user->notify(new MaXacMinhSo($ma, $so));
        } catch (TransportExceptionInterface $loi) {
            report($loi);
            Cache::forget($this->khoa($user));
            $this->tuChoi('so', 'Chưa gửi được email. Vui lòng thử lại sau ít phút.');
        }
    }

    /**
     * @throws ValidationException
     */
    public function xacNhan(User $user, string $ma): void
    {
        $cho = Cache::get($this->khoa($user));
        if ($cho === null) {
            $this->tuChoi('ma', 'Mã đã hết hạn hoặc chưa được gửi. Bấm "Gửi mã" để nhận mã mới.');
        }
        if (! Hash::check(trim($ma), $cho['ma'])) {
            if (RateLimiter::hit($this->khoaSai($user), self::HAN_GIAY) >= self::SAI_TOI_DA) {
                Cache::forget($this->khoa($user));
                $this->tuChoi('ma', 'Sai quá nhiều lần nên mã đã bị hủy. Bấm "Gửi mã" để nhận mã mới.');
            }
            $this->tuChoi('ma', 'Mã không đúng. Kiểm tra lại email hoặc bấm "Gửi mã" để nhận mã mới.');
        }

        Cache::forget($this->khoa($user));
        $this->lienKet($user, $cho);
    }

    /**
     * So chua co ho so thi go tay la du. So da co ho so thi phai la mot trong ba: ho so ghi dung email vua nhan ma,
     * moi don deu do chinh tai khoan nay dat, hoac co ma hoa don mua tai quay cua so do.
     * Khong nhan ma don dat tren trang web: ai cung dat duoc don bang so cua nguoi khac.
     */
    private function duocGan(User $user, string $email, string $so, string $maHoaDon): bool
    {
        $khach = DB::table('khach_hang')->where('so_dien_thoai', $so)->first();
        if ($khach === null || (int) $khach->tai_khoan_id === $user->id) {
            return true;
        }
        if ($khach->email !== null && Str::lower($khach->email) === Str::lower($email)) {
            return true;
        }

        $don = DB::table('don_hang')->where('khach_hang_id', $khach->id)->whereNull('don_goc_id');
        $tongDon = (clone $don)->count();
        if ($tongDon > 0 && $tongDon === (clone $don)->where('kenh', 'truc_tuyen')->where('nguoi_tao_id', $user->id)->count()) {
            return true;
        }

        $maHoaDon = Str::upper(trim($maHoaDon));

        return preg_match('/^DH(\d{6,18})\z/', $maHoaDon, $khop) === 1
            && DonCuaKhach::ma((int) $khop[1]) === $maHoaDon
            && (clone $don)->where('id', (int) $khop[1])->where('kenh', 'tai_quay')->where('trang_thai', 'hoan_thanh')->exists();
    }

    private function tuChoiHoaDon(): never
    {
        $this->tuChoi('hoaDon', 'Số này đã có hồ sơ mua hàng. Quét hoặc nhập đúng mã trên một hóa đơn mua tại cửa hàng bằng số này. Mất hóa đơn thì liên hệ cửa hàng.');
    }

    /** @param  array{so: string, email: string, hoa_don: string}  $cho */
    private function lienKet(User $user, array $cho): void
    {
        DB::transaction(function () use ($user, $cho): void {
            $so = $cho['so'];
            $khach = DB::table('khach_hang')->where('so_dien_thoai', $so)->lockForUpdate()->first();
            if ($khach !== null && $khach->tai_khoan_id !== null && (int) $khach->tai_khoan_id !== $user->id) {
                $this->tuChoi('so', 'Số này đang liên kết với tài khoản khác. Vui lòng liên hệ cửa hàng.');
            }

            // Kiem lai: trong luc cho ma, so nay co the vua co don moi tai quay.
            if (! $this->duocGan($user, $cho['email'], $so, $cho['hoa_don'])) {
                $this->tuChoiHoaDon();
            }

            // Doi so thi bo lien ket cu; khach va lich su mua van con.
            DB::table('khach_hang')->where('tai_khoan_id', $user->id)->where('so_dien_thoai', '!=', $so)
                ->update(['tai_khoan_id' => null, 'updated_at' => now()]);

            if ($khach !== null) {
                DB::table('khach_hang')->where('id', $khach->id)->update(['tai_khoan_id' => $user->id, 'updated_at' => now()]);
            } elseif (! app(KhachTheoSo::class)->tao($so, $user->name, [
                'tai_khoan_id' => $user->id,
                // Khong ghi email: duocGan() mien hoa don theo email nay, nen chi nhan vien duoc ghi.
                'dia_chi' => $user->dia_chi,
            ])) {
                // Nguoi khac vua tao khach voi so nay giua luc doc va ghi.
                $this->tuChoi('so', 'Số này vừa được ghi nhận. Bấm "Gửi mã" để thử lại.');
            }
        });
    }

    private function khoa(User $user): string
    {
        return 'xac-minh-so:'.$user->id;
    }

    private function khoaSai(User $user): string
    {
        return 'xac-minh-so-sai:'.$user->id;
    }

    private function tuChoi(string $o, string $thongBao): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
