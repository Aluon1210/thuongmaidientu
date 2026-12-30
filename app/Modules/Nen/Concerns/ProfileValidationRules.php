<?php

namespace App\Modules\Nen\Concerns;

use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\XacThuc\Concerns\PasswordValidationRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    use PasswordValidationRules;

    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * So dien thoai va dia chi khach tu khai; kiem tra so nguoi dung go, qua roi moi SoDienThoai::chuanHoa.
     *
     * @return array<string, array<int, string|Closure>>
     */
    protected function lienHeRules(): array
    {
        return [
            'so_dien_thoai' => ['required', 'string', SoDienThoai::luat()],
            'dia_chi' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Doi email phai nhap mat khau hien tai: email moi nhan duoc thu dat lai mat khau,
     * nen nguoi ngoi vao may dang mo san co the lay luon tai khoan.
     *
     * @return array<string, array<int, Password|ValidationRule|array<mixed>|string>>
     */
    protected function doiEmailRules(User $user, string $email): array
    {
        return $user->laEmailKhac($email) ? ['current_password' => $this->currentPasswordRules()] : [];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
