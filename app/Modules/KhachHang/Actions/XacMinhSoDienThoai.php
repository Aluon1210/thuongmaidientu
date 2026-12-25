<?php

namespace App\Modules\KhachHang\Actions;

use App\Models\User;
use App\Modules\KhachHang\Support\TinNhan;
use App\Support\SoDienThoai;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Xac minh so dien thoai bang ma 6 so, roi lien ket tai khoan voi khach hang cua so do
 * (thiet ke: mua-hang-va-tai-khoan-khach). Lien ket chi duoc ghi o day, nen co lien ket tuc la da xac minh.
 */
class XacMinhSoDienThoai
{
    private const HAN_GIAY = 300;

    private const SAI_TOI_DA = 5;

    /**
     * @throws ValidationException
     */
    public function guiMa(User $user, string $soDienThoai): void
    {
        $so = SoDienThoai::chuanHoa($soDienThoai);
        if (! preg_match(SoDienThoai::DANG, $so)) {
            $this->tuChoi('so', 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.');
        }
        if (! TinNhan::sanSang()) {
            $this->tuChoi('so', 'Cửa hàng chưa mở xác minh số điện thoại.');
        }

        // [khoa => [so lan, trong bao nhieu giay]], tinh rieng theo tai khoan va theo so.
        $gioiHan = [];
        foreach (["tk:{$user->id}", "so:{$so}"] as $doiTuong) {
            $gioiHan["tin-nhan-phut:{$doiTuong}"] = [1, 60];
            $gioiHan["tin-nhan-ngay:{$doiTuong}"] = [5, 86400];
        }
        foreach ($gioiHan as $khoa => [$toiDa]) {
            if (RateLimiter::tooManyAttempts($khoa, $toiDa)) {
                $this->tuChoi('so', 'Bạn vừa yêu cầu mã quá nhiều lần. Thử lại sau '.(int) ceil(RateLimiter::availableIn($khoa) / 60).' phút.');
            }
        }
        foreach ($gioiHan as $khoa => [, $giay]) {
            RateLimiter::hit($khoa, $giay);
        }

        $ma = (string) random_int(100000, 999999);
        Cache::put($this->khoa($user), ['so' => $so, 'ma' => Hash::make($ma)], self::HAN_GIAY);
        RateLimiter::clear($this->khoaSai($user));
        TinNhan::gui($so, "Ma xac minh cua ban la {$ma}, het han sau 5 phut.");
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
            $this->tuChoi('ma', 'Mã không đúng. Kiểm tra lại tin nhắn hoặc bấm "Gửi mã" để nhận mã mới.');
        }

        Cache::forget($this->khoa($user));
        $this->lienKet($user, $cho['so']);
    }

    private function lienKet(User $user, string $so): void
    {
        DB::transaction(function () use ($user, $so): void {
            $khach = DB::table('khach_hang')->where('so_dien_thoai', $so)->lockForUpdate()->first();
            if ($khach !== null && $khach->tai_khoan_id !== null && (int) $khach->tai_khoan_id !== $user->id) {
                $this->tuChoi('so', 'Số này đang liên kết với tài khoản khác. Vui lòng liên hệ cửa hàng.');
            }

            // Doi so thi bo lien ket cu; khach va lich su mua van con.
            DB::table('khach_hang')->where('tai_khoan_id', $user->id)->where('so_dien_thoai', '!=', $so)
                ->update(['tai_khoan_id' => null, 'updated_at' => now()]);

            if ($khach !== null) {
                DB::table('khach_hang')->where('id', $khach->id)->update(['tai_khoan_id' => $user->id, 'updated_at' => now()]);
            } else {
                DB::table('khach_hang')->insert([
                    'tai_khoan_id' => $user->id,
                    'so_dien_thoai' => $so,
                    'ten' => $user->name,
                    'email' => $user->email,
                    'dia_chi' => $user->dia_chi,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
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
