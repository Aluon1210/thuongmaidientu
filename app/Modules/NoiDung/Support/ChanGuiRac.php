<?php

namespace App\Modules\NoiDung\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Gioi han so lan gui noi dung tu trang web trong mot gio; dung cho danh gia (ND-06) va binh luan sau nay. */
class ChanGuiRac
{
    /**
     * @param  array<string, int>  $gioiHan  [khoa => so lan moi gio]
     *
     * @throws ValidationException
     */
    public static function dem(array $gioiHan, string $o): void
    {
        foreach ($gioiHan as $khoa => $toiDa) {
            if (RateLimiter::tooManyAttempts($khoa, $toiDa)) {
                throw ValidationException::withMessages([$o => 'Bạn gửi quá nhiều lần. Thử lại sau '.(int) ceil(RateLimiter::availableIn($khoa) / 60).' phút.']);
            }
        }
        foreach (array_keys($gioiHan) as $khoa) {
            RateLimiter::hit($khoa, 3600);
        }
    }
}
