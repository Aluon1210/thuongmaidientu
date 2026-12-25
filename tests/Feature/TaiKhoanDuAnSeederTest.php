<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TaiKhoanDuAnSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class TaiKhoanDuAnSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.tai_khoan_du_an' => [
            'email' => 'chu.duan@example.com, khu-vuc.duan@example.com, cua-hang.duan@example.com, thu-ngan-1.duan@example.com, thu-ngan-2.duan@example.com, thu-ngan-3.duan@example.com',
            'mat_khau' => 'mat-khau-thu',
        ]]);
    }

    public function test_accounts_can_log_in_with_correct_scope_without_duplicates(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $existing = User::factory()->create(['email' => 'thu-ngan-1.duan@example.com']);
        $this->seed(TaiKhoanDuAnSeeder::class);
        $count = User::query()->count();
        $this->seed(TaiKhoanDuAnSeeder::class);
        $this->assertSame($count, User::query()->count());
        $this->assertSame($existing->id, User::query()->where('email', $existing->email)->sole()->id);

        $accounts = [
            'chu.duan@example.com' => ['DN', 'super_admin'],
            'khu-vuc.duan@example.com' => ['B-MT', 'Quản lý'],
            'cua-hang.duan@example.com' => ['B01', 'Quản lý'],
            'thu-ngan-1.duan@example.com' => ['B01', 'Thu ngân'],
            'thu-ngan-2.duan@example.com' => ['B01', 'Thu ngân'],
            'thu-ngan-3.duan@example.com' => ['B01', 'Thu ngân'],
        ];
        foreach ($accounts as $email => [$code, $role]) {
            $user = User::query()->where('email', $email)->sole();
            $unit = OrgUnit::query()->where('code', $code)->sole();
            $user->workAt($unit);
            $this->assertTrue(Hash::check('mat-khau-thu', $user->password));
            $this->assertTrue($user->hasVerifiedEmail());
            $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
            $this->assertSame(1, $user->assignments()->count());
            $this->assertTrue($user->hasRole($role));
            $this->assertTrue($user->canAccessUnit(OrgUnit::query()->where('code', 'B01')->sole()));
            $this->assertSame($code === 'DN', $user->canAccessUnit(OrgUnit::query()->where('code', 'A01')->sole()));
        }
        setPermissionsTeamId(null);
    }

    public function test_shared_password_accounts_are_not_created_in_production(): void
    {
        $this->app->instance('env', 'production');
        $this->app->make(TaiKhoanDuAnSeeder::class)->run();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_thieu_cau_hinh_thi_khong_tao_va_sai_so_email_thi_bao_loi(): void
    {
        config(['app.tai_khoan_du_an.mat_khau' => '']);
        $this->app->make(TaiKhoanDuAnSeeder::class)->run();
        $this->assertDatabaseCount('users', 0);

        config(['app.tai_khoan_du_an' => ['email' => 'mot.duan@example.com', 'mat_khau' => 'mat-khau-thu']]);
        $this->expectException(RuntimeException::class);
        $this->app->make(TaiKhoanDuAnSeeder::class)->run();
    }
}
