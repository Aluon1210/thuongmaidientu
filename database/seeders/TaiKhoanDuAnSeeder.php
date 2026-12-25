<?php

namespace Database\Seeders;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class TaiKhoanDuAnSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        // Email va mat khau that nam trong .env, khong ghi vao ma: kho ma cong khai.
        $emails = array_map(trim(...), explode(',', config()->string('app.tai_khoan_du_an.email')));
        $matKhau = config()->string('app.tai_khoan_du_an.mat_khau');

        if ($emails === [''] || $matKhau === '') {
            return;
        }

        // Thu tu khop voi thu tu email; chay lai se dat lai mat khau chung.
        $accounts = [
            ['Chủ doanh nghiệp', 'DN', Role::OWNER],
            ['Quản lý khu vực Miền Trung', 'B-MT', 'Quản lý'],
            ['Quản lý cửa hàng Đà Nẵng', 'B01', 'Quản lý'],
            ['Nhân viên Đà Nẵng 1', 'B01', 'Thu ngân'],
            ['Nhân viên Đà Nẵng 2', 'B01', 'Thu ngân'],
            ['Nhân viên Đà Nẵng 3', 'B01', 'Thu ngân'],
        ];

        if (count($emails) !== count($accounts)) {
            throw new RuntimeException('TAI_KHOAN_DU_AN_EMAIL phai co dung '.count($accounts).' email.');
        }

        DB::transaction(function () use ($accounts, $emails, $matKhau): void {
            foreach ($accounts as $i => [$name, $code, $roleName]) {
                $email = $emails[$i];
                $unit = OrgUnit::query()->where('code', $code)->firstOrFail();
                $role = Role::findByName($roleName, 'web');
                $user = User::query()->firstOrNew(['email' => $email]);
                $user->fill(['name' => $name, 'is_active' => true]);
                if (! $user->exists || ! Hash::check($matKhau, $user->password)) {
                    $user->password = $matKhau;
                }
                if ($user->email_verified_at === null) {
                    $user->setAttribute('email_verified_at', now());
                }
                $user->save();
                $user->forceFill(['ma_nhan_vien' => $user->ma_nhan_vien ?? User::staffCode($user->id)])->save();
                $user->assignments()->firstOrCreate([
                    'org_unit_id' => $unit->id,
                    'role_id' => $role->id,
                ]);
            }
        });
    }
}
