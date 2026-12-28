<?php

namespace App\Modules\XacThuc\Actions\Fortify;

use App\Modules\Nen\Concerns\ProfileValidationRules;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\XacThuc\Concerns\PasswordValidationRules;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $input['so_dien_thoai'] = SoDienThoai::chuanHoa((string) ($input['so_dien_thoai'] ?? ''));

        Validator::make($input, [
            ...$this->profileRules(),
            ...$this->lienHeRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        // Tran so tai khoan moi moi dia chi mang (VH-05); dem sau khi du lieu hop le.
        $khoa = 'dang-ky:ip:'.request()->ip();
        $muc = config('gioi-han.dang_ky_ip');
        if (RateLimiter::tooManyAttempts($khoa, $muc['so_lan'])) {
            throw ValidationException::withMessages(['email' => 'Đã có nhiều tài khoản được tạo từ mạng này. Thử lại sau '.max(1, (int) ceil(RateLimiter::availableIn($khoa) / 60)).' phút.']);
        }
        RateLimiter::hit($khoa, $muc['phut'] * 60);

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'so_dien_thoai' => $input['so_dien_thoai'],
            'dia_chi' => $input['dia_chi'],
        ]);
    }
}
