<?php

namespace App\Modules\NoiDung\Support;

use App\Modules\Nen\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Kiem noi dung khach gui tu trang web va gioi han so lan; dung chung cho danh gia va binh luan. */
class NguoiGui
{
    /**
     * @param  array<string, mixed>  $duLieu  ho_ten, email chi doc khi khach vang lai
     * @param  array<string, list<string>>  $quyTac  quy tac cua cac o rieng
     * @param  array<string, string>  $ten  ten hien cua cac o rieng
     * @param  string  $loai  danh_gia, binh_luan: khoa dem va khoa loi khi gui qua nhieu
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public static function kiem(?User $khach, array $duLieu, array $quyTac, array $ten, string $loai, string $diaChiMang): array
    {
        if ($khach !== null) {
            $duLieu = ['ho_ten' => mb_substr($khach->name, 0, 100), 'email' => $khach->email] + $duLieu;
        }
        foreach (['ho_ten', 'email', 'noi_dung'] as $o) {
            if (is_string($duLieu[$o] ?? null)) {
                $duLieu[$o] = trim($duLieu[$o]);
            }
        }
        if (is_string($duLieu['email'] ?? null)) {
            $duLieu['email'] = Str::lower($duLieu['email']);
        }

        $hopLe = Validator::make($duLieu, $quyTac + [
            'ho_ten' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [], $ten + ['ho_ten' => 'họ tên', 'email' => 'email'])->validate();

        // Nhieu nguoi chung mot dia chi mang (wifi cua hang, mang di dong) nen gioi han theo dia chi rong hon.
        ChanGuiRac::dem([
            $loai.':ip:'.$diaChiMang => 20,
            $khach !== null ? $loai.':tk:'.$khach->id : $loai.':email:'.sha1($hopLe['email']) => 5,
        ], $loai);

        return $hopLe;
    }
}
