<?php

namespace Tests\Feature;

use App\Modules\Nen\Filament\Resources\Users\Pages\CreateUser;
use App\Modules\Nen\Filament\Resources\Users\Pages\EditUser;
use App\Modules\Nen\Filament\Resources\Users\Pages\ListUsers;
use App\Modules\Nen\Filament\Resources\Users\UserResource;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Ho so nhan vien: ma nhan vien, CCCD ma hoa khi luu, ai xem duoc CCCD (thay doi OpenSpec ho-so-nhan-vien).
 * Dung du lieu mau cua DemoOrgSeeder (xem so do trong OrgScopeTest).
 */
class StaffProfileTest extends TestCase
{
    use RefreshDatabase;

    private const CCCD = '001234567890';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_nhan_vien_mau_deu_co_ma_theo_so_thu_tu_tai_khoan(): void
    {
        $cashier = $this->staff('thungan.a01@example.com');

        $this->assertSame(User::staffCode($cashier->id), $cashier->ma_nhan_vien);
        $this->assertSame(0, User::query()->whereNull('ma_nhan_vien')->count());
    }

    public function test_tao_nhan_vien_dien_san_ma_ke_tiep_va_luu_ho_so(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $this->actAs('ql.a01@example.com', 'A01');
        $nextCode = User::staffCode((int) User::query()->max('id') + 1);

        Livewire::test(CreateUser::class)
            ->assertFormSet(['ma_nhan_vien' => $nextCode])
            ->fillForm($this->newCashier(['so_cccd' => self::CCCD, 'ngay_cap_cccd' => '2021-05-10', 'noi_cap_cccd' => 'Cục Cảnh sát QLHC về TTXH']))
            ->call('create')
            ->assertHasNoFormErrors();

        $created = $this->staff('moi@example.com');
        $this->assertSame($nextCode, $created->ma_nhan_vien);
        $this->assertSame(self::CCCD, $created->so_cccd);
        $this->assertSame('2021-05-10', $created->ngay_cap_cccd?->toDateString());

        $undoRepeaterFake();
    }

    public function test_bieu_mau_bao_loi_ma_va_cccd_khong_hop_le(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $this->actAs('ql.a01@example.com', 'A01');

        foreach ([
            [['ma_nhan_vien' => ''], ['ma_nhan_vien' => 'required']],
            [['ma_nhan_vien' => 'NV0001'], ['ma_nhan_vien' => 'unique']],
            [['so_cccd' => '123456789'], ['so_cccd' => 'regex']],
            [['so_cccd' => '00123456789a'], ['so_cccd' => 'regex']],
            [['ngay_cap_cccd' => now()->addDay()->toDateString()], ['ngay_cap_cccd']],
        ] as [$input, $errors]) {
            Livewire::test(CreateUser::class)
                ->fillForm($this->newCashier($input))
                ->call('create')
                ->assertHasFormErrors($errors);
        }

        $this->assertDatabaseMissing('users', ['email' => 'moi@example.com']);

        $undoRepeaterFake();
    }

    public function test_cccd_luu_dang_ma_hoa_va_sua_nhan_vien_khong_lam_mat_cccd(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $cashier = $this->staff('thungan.a01@example.com');
        $cashier->update(['so_cccd' => self::CCCD]);

        $raw = DB::table('users')->where('id', $cashier->id)->value('so_cccd');
        $this->assertNotSame(self::CCCD, $raw);
        $this->assertStringNotContainsString(self::CCCD, (string) $raw);
        $this->assertArrayNotHasKey('so_cccd', $cashier->fresh()->toArray());
        $this->assertArrayNotHasKey('ma_pin', $cashier->fresh()->toArray());

        $this->actAs('ql.a01@example.com', 'A01');
        Livewire::test(EditUser::class, ['record' => $cashier->getRouteKey()])
            ->assertFormSet(['so_cccd' => self::CCCD])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(self::CCCD, $cashier->fresh()->so_cccd);

        $undoRepeaterFake();
    }

    public function test_ke_toan_khong_mo_duoc_bieu_mau_sua_va_danh_sach_khong_co_cccd(): void
    {
        $cashier = $this->staff('thungan.a01@example.com');
        $this->actAs('ketoan@example.com', 'DN');

        $this->get(UserResource::getUrl('edit', ['record' => $cashier]))->assertForbidden();

        Livewire::test(ListUsers::class)
            ->assertTableColumnExists('ma_nhan_vien')
            ->assertTableColumnDoesNotExist('so_cccd');
    }

    public function test_khong_ai_tu_sua_ho_so_cua_minh_ke_ca_chu(): void
    {
        $manager = $this->actAs('ql.a01@example.com', 'A01');
        $this->get(UserResource::getUrl('edit', ['record' => $manager]))->assertForbidden();

        // Chu mo duoc trang sua chinh minh (vuot quy tac phan quyen) nhung phan ho so bi khoa.
        $owner = $this->actAs('chu@example.com', 'DN');
        Livewire::test(EditUser::class, ['record' => $owner->getRouteKey()])
            ->assertFormFieldIsDisabled('ma_nhan_vien')
            ->assertFormFieldIsDisabled('so_cccd')
            ->assertFormFieldIsDisabled('ngay_cap_cccd')
            ->assertFormFieldIsDisabled('noi_cap_cccd');
    }

    public function test_chu_khong_doi_duoc_email_mat_khau_cua_minh_trong_quan_tri(): void
    {
        $chu = $this->actAs('chu@example.com', 'DN');

        // set() gui thang du lieu nhu nguoi sua yeu cau tren trinh duyet, khong qua o bi khoa.
        Livewire::test(EditUser::class, ['record' => $chu->getRouteKey()])
            ->assertFormFieldIsDisabled('email')
            ->assertFormFieldIsHidden('password')
            ->assertSee('Đổi email, mật khẩu của bạn')
            ->set('data.name', 'Tên Mới')
            ->set('data.email', 'ke-khac@example.com')
            ->set('data.password', 'mat-khau-ke-khac')
            ->call('save')
            ->assertHasNoFormErrors();

        $chu->refresh();
        $this->assertSame(['Tên Mới', 'chu@example.com'], [$chu->name, $chu->email]);
        $this->assertTrue(Hash::check('password', $chu->password));
    }

    public function test_nhat_ky_ghi_ma_nhan_vien_khong_ghi_cccd(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $cashier = $this->staff('thungan.a01@example.com');
        $this->actAs('ql.a01@example.com', 'A01');

        Livewire::test(EditUser::class, ['record' => $cashier->getRouteKey()])
            ->fillForm(['ma_nhan_vien' => 'TN-A01', 'so_cccd' => self::CCCD])
            ->call('save')
            ->assertHasNoFormErrors();

        $log = Activity::query()->where('subject_type', $cashier->getMorphClass())->where('subject_id', $cashier->id)->latest('id')->firstOrFail();
        $this->assertSame('TN-A01', $log->attribute_changes['attributes']['ma_nhan_vien'] ?? null);
        $this->assertStringNotContainsString(self::CCCD, Activity::query()->get(['attribute_changes', 'properties'])->toJson());

        $undoRepeaterFake();
    }

    public function test_nhan_vien_tu_xem_ho_so_chi_doc_khach_khong_thay(): void
    {
        $cashier = $this->staff('thungan.a01@example.com');
        $cashier->update(['so_cccd' => self::CCCD, 'noi_cap_cccd' => 'Hà Nội']);

        $this->actingAs($cashier)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-test="staff-profile"', false)
            ->assertSee($cashier->ma_nhan_vien)
            ->assertSee(self::CCCD)
            ->assertSee('Hà Nội')
            ->assertDontSee('wire:model="so_cccd"', false)
            ->assertDontSee('wire:model="ma_nhan_vien"', false);

        // Nguoi khac thi phien khac: phien cu gan voi mat khau cua nguoi truoc.
        $this->flushSession();
        $this->actingAs(User::factory()->create())->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('data-test="staff-profile"', false);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function newCashier(array $override = []): array
    {
        return [
            'name' => 'Thu Ngân Mới',
            'email' => 'moi@example.com',
            'password' => 'password123',
            'assignments' => [['org_unit_id' => $this->unit('A01')->id, 'role_id' => $this->role('Thu ngân')->id]],
            ...$override,
        ];
    }

    private function actAs(string $email, string $unitCode): User
    {
        $user = $this->staff($email)->workAt($this->unit($unitCode));
        $this->actingAs($user);

        return $user;
    }

    private function staff(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function unit(string $code): OrgUnit
    {
        return OrgUnit::query()->where('code', $code)->firstOrFail();
    }

    private function role(string $name): Role
    {
        return Role::query()->with('permissions')->where('name', $name)->firstOrFail();
    }
}
