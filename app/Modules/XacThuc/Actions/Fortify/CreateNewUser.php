<?php

namespace App\Modules\XacThuc\Actions\Fortify;

use App\Modules\Nen\Concerns\ProfileValidationRules;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\XacThuc\Concerns\PasswordValidationRules;
use Illuminate\Support\Facades\Validator;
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

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'so_dien_thoai' => $input['so_dien_thoai'],
            'dia_chi' => $input['dia_chi'],
        ]);
    }
}
