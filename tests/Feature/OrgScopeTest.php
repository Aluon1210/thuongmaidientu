<?php

namespace Tests\Feature;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Filament\Resources\OrgUnits\OrgUnitResource;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\EditOrgUnit;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\ListOrgUnits;
use App\Modules\Nen\Filament\Resources\Users\Pages\CreateUser;
use App\Modules\Nen\Filament\Resources\Users\Pages\ListUsers;
use App\Modules\Nen\Filament\Resources\Users\UserResource;
use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Pham vi du lieu va phan quyen theo cay to chuc. Dung du lieu mau cua DemoOrgSeeder:
 *
 *   DN Cong ty Demo ............ chu@, ketoan@
 *   ├─ A Chuoi A ............... ql.chuoia@
 *   │  ├─ A-MB Mien Bac ........ ql.mienbac@
 *   │  │  ├─ A01 ............... ql.a01@ (Quan ly), thungan.a01@, thukho.a01@
 *   │  │  └─ A02 ............... ql.a01@ (Thu ngan)
 *   │  ├─ A-MN Mien Nam ─ A11
 *   │  └─ A-KHO
 *   └─ B Chuoi B ............... ql.chuoib@
 *      └─ B-MT ─ B01
 */
class OrgScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_store_manager_only_sees_own_store_in_org_tree(): void
    {
        $this->actAs('ql.a01@example.com', 'A01');

        Livewire::test(ListOrgUnits::class)
            ->assertCanSeeTableRecords($this->units('A01'))
            ->assertCanNotSeeTableRecords($this->units('A02', 'A', 'B', 'B01'));
    }

    public function test_chain_manager_sees_whole_chain_but_not_other_chain(): void
    {
        $this->actAs('ql.chuoia@example.com', 'A');

        Livewire::test(ListOrgUnits::class)
            ->assertCanSeeTableRecords($this->units('A', 'A-MB', 'A01', 'A02', 'A-MN', 'A11', 'A-KHO'))
            ->assertCanNotSeeTableRecords($this->units('DN', 'B', 'B-MT', 'B01'));
    }

    public function test_store_manager_cannot_open_another_store(): void
    {
        $manager = $this->staff('ql.a01@example.com');

        $this->actingAs($manager)
            ->get(OrgUnitResource::getUrl('edit', ['record' => $this->unit('B01')]))
            ->assertNotFound();

        $this->actingAs($manager)
            ->get(OrgUnitResource::getUrl('edit', ['record' => $this->unit('A01')]))
            ->assertOk();
    }

    /** NM-12: don vi cha nam ngoai pham vi nguoi sua thi van luu duoc ho so, va khong chuyen duoc di noi khac. */
    public function test_manager_can_save_own_unit_but_not_move_it(): void
    {
        foreach (['ql.a01@example.com' => 'A01', 'ql.chuoia@example.com' => 'A'] as $email => $code) {
            $this->actAs($email, $code);
            $unit = $this->unit($code);
            $parent = $unit->parent_id;

            Livewire::test(EditOrgUnit::class, ['record' => $unit->id])
                ->assertFormFieldIsDisabled('parent_id')
                ->assertSee('Ô này giữ nguyên đơn vị cha hiện có.')
                ->fillForm(['phone' => '024 2222'])
                ->call('save')
                ->assertHasNoFormErrors();

            // Gui thang don vi cha khac, khong qua o chon.
            Livewire::test(EditOrgUnit::class, ['record' => $unit->id])
                ->set('data.parent_id', $this->unit('B-MT')->id)
                ->call('save')
                ->assertHasFormErrors(['parent_id']);

            $unit->refresh();
            $this->assertSame(['024 2222', $parent], [$unit->phone, $unit->parent_id]);
        }

        // Nguoi duoc doi van chi chon duoc don vi trong pham vi.
        Livewire::test(EditOrgUnit::class, ['record' => $this->unit('A01')->id])
            ->assertFormFieldIsEnabled('parent_id')
            ->set('data.parent_id', $this->unit('B-MT')->id)
            ->call('save')
            ->assertHasFormErrors(['parent_id']);

        $this->assertSame($this->unit('A-MB')->id, $this->unit('A01')->parent_id);

        // NM-13: o mo thi giu cau goi y cu.
        $this->actAs('chu@example.com', 'DN');
        Livewire::test(EditOrgUnit::class, ['record' => $this->unit('A01')->id])
            ->assertSee('Chỉ hiện các đơn vị trong phạm vi của bạn')
            ->assertDontSee('Ô này giữ nguyên đơn vị cha hiện có.');
    }

    public function test_active_unit_defaults_to_highest_assignment_and_can_be_switched(): void
    {
        // Lan: Quan ly o A01, Thu ngan o A02.
        $lan = $this->staff('ql.a01@example.com');

        $this->actingAs($lan)->get('/admin')->assertOk()
            ->assertSessionHas(SetActiveOrgUnit::SESSION_KEY, $this->unit('A01')->id);
        $this->get(OrgUnitResource::getUrl('index'))->assertOk();

        $this->post(route('active-unit.switch', $this->unit('A02')))
            ->assertRedirect()
            ->assertSessionHas(SetActiveOrgUnit::SESSION_KEY, $this->unit('A02')->id);

        // O A02 Lan chi la thu ngan: khong co quyen xem co cau to chuc.
        $this->get(OrgUnitResource::getUrl('index'))->assertForbidden();

        // Khong chon duoc don vi minh khong co phan cong.
        $this->post(route('active-unit.switch', $this->unit('B01')))->assertForbidden();
    }

    public function test_assignment_rules_follow_scope_and_permissions(): void
    {
        $manager = $this->role('Quản lý');
        $cashier = $this->role('Thu ngân');
        $owner = $this->role(Role::OWNER);

        $chainManager = $this->actAs('ql.chuoia@example.com', 'A');
        $this->assertTrue($chainManager->canAssign($this->unit('A01'), $manager), 'Quan ly chuoi bo nhiem quan ly cua hang');
        $this->assertTrue($chainManager->canAssign($this->unit('A'), $cashier), 'Vai tro thap hon o chinh don vi minh');
        $this->assertFalse($chainManager->canAssign($this->unit('A'), $manager), 'Vai tro ngang minh chi o don vi con');
        $this->assertFalse($chainManager->canAssign($this->unit('B01'), $cashier), 'Ngoai pham vi');
        $this->assertFalse($chainManager->canAssign($this->unit('DN'), $owner), 'Chi chu bo nhiem chu');

        $storeManager = $this->actAs('ql.a01@example.com', 'A01');
        $this->assertTrue($storeManager->canAssign($this->unit('A01'), $cashier));
        $this->assertFalse($storeManager->canAssign($this->unit('A01'), $manager));
        $this->assertFalse($storeManager->canAssign($this->unit('A02'), $cashier), 'A02 khong nam duoi A01');

        // Vai tro chu tu tao, co quyen quan ly khong co: quan ly khong gan duoc, chu thi duoc.
        $supervisor = Role::create(['name' => 'Giám sát vùng']);
        $supervisor->givePermissionTo([
            ...RoleSeeder::DEFAULT_ROLES['Quản lý'],
            Permission::findOrCreate('View:ManageBusinessSettings', 'web'),
        ]);

        $chainManager = $this->actAs('ql.chuoia@example.com', 'A');
        $this->assertFalse($chainManager->canAssign($this->unit('A-MB'), $supervisor));

        $boss = $this->actAs('chu@example.com', 'DN');
        $this->assertTrue($boss->canAssign($this->unit('A-MB'), $supervisor));
        $this->assertFalse($boss->canAssign($this->unit('A'), $owner), 'Chu doanh nghiep chi dat o goc');
    }

    public function test_staff_working_in_two_branches_is_managed_by_common_superior_only(): void
    {
        $lan = $this->staff('ql.a01@example.com');

        $this->assertTrue($this->actAs('ql.mienbac@example.com', 'A-MB')->canManageStaff($lan));
        $this->assertFalse($this->actAs('ql.chuoib@example.com', 'B')->canManageStaff($lan));
        $this->assertFalse($this->actAs('ql.a01@example.com', 'A01')->canManageStaff($lan), 'Khong tu sua chinh minh');

        $traveller = User::factory()->create();
        $traveller->assignments()->createMany([
            ['org_unit_id' => $this->unit('A01')->id, 'role_id' => $this->role('Thu ngân')->id],
            ['org_unit_id' => $this->unit('B01')->id, 'role_id' => $this->role('Thu ngân')->id],
        ]);

        $this->assertFalse($this->actAs('ql.chuoia@example.com', 'A')->canManageStaff($traveller));
        $this->assertTrue($this->actAs('chu@example.com', 'DN')->canManageStaff($traveller));
    }

    /**
     * Bao loi neu shield:generate ghi de OrgUnitPolicy / UserPolicy bang ban chi kiem tra quyen.
     */
    public function test_policies_keep_scope_and_rank_rules(): void
    {
        $peer = User::factory()->create();
        $peer->assignments()->create(['org_unit_id' => $this->unit('A01')->id, 'role_id' => $this->role('Quản lý')->id]);

        $storeManager = $this->staff('ql.a01@example.com');

        // Quan ly ngang hang cung cua hang: thay trong danh sach nhung khong duoc sua.
        $this->actingAs($storeManager)
            ->get(UserResource::getUrl('edit', ['record' => $peer]))
            ->assertForbidden();

        $storeManager->workAt($this->unit('A01'));
        $this->assertFalse($storeManager->can('delete', $this->unit('A01')), 'Khong tu xoa don vi minh dang lam');
        $this->assertFalse($storeManager->can('update', $this->unit('A02')), 'Ngoai pham vi');
        $this->assertTrue($storeManager->can('update', $this->unit('A01')));
    }

    public function test_store_manager_only_sees_staff_working_in_scope(): void
    {
        $this->actAs('ql.a01@example.com', 'A01');

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$this->staff('thungan.a01@example.com'), $this->staff('thukho.a01@example.com')])
            ->assertCanNotSeeTableRecords([
                $this->staff('ql.mienbac@example.com'),
                $this->staff('ql.chuoib@example.com'),
                $this->staff('ketoan@example.com'),
            ]);
    }

    public function test_store_manager_can_create_cashier_but_not_another_manager(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $this->actAs('ql.a01@example.com', 'A01');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Thu Ngân Mới',
                'email' => 'moi@example.com',
                'password' => 'password123',
                'assignments' => [['org_unit_id' => $this->unit('A01')->id, 'role_id' => $this->role('Thu ngân')->id]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = $this->staff('moi@example.com');
        $this->assertSame([[$this->unit('A01')->id, $this->role('Thu ngân')->id]],
            $created->assignments->map(fn ($a): array => [$a->org_unit_id, $a->role_id])->all());
        $this->assertNotNull($created->email_verified_at);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Quản Lý Thứ Hai',
                'email' => 'ql2@example.com',
                'password' => 'password123',
                'assignments' => [['org_unit_id' => $this->unit('A01')->id, 'role_id' => $this->role('Quản lý')->id]],
            ])
            ->call('create')
            ->assertHasFormErrors(['assignments.0.role_id']);

        $this->assertDatabaseMissing('users', ['email' => 'ql2@example.com']);

        $undoRepeaterFake();
    }

    public function test_sync_assignments_rechecks_rights_outside_the_form(): void
    {
        $storeManager = $this->actAs('ql.a01@example.com', 'A01');
        $cashier = $this->staff('thungan.a01@example.com');

        $this->expectException(AuthorizationException::class);

        $cashier->syncAssignments([['org_unit_id' => $this->unit('B01')->id, 'role_id' => $this->role('Thu ngân')->id]], $storeManager);
    }

    public function test_only_active_staff_with_an_assignment_can_open_admin(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->get('/admin')->assertForbidden();

        $cashier = $this->staff('thungan.a01@example.com');
        $cashier->update(['is_active' => false]);
        $this->actingAs($cashier)->get('/admin')->assertForbidden();
    }

    public function test_roles_created_while_working_in_a_unit_stay_global(): void
    {
        $this->actAs('chu@example.com', 'A01');

        $role = Role::create(['name' => 'Giao hàng']);

        $this->assertNull($role->fresh()?->getAttribute('org_unit_id'));
    }

    public function test_unit_with_children_or_staff_cannot_be_deleted(): void
    {
        $this->assertFalse($this->unit('A01')->canBeDeleted(), 'Con nhan vien');
        $this->assertFalse($this->unit('A-MN')->canBeDeleted(), 'Con don vi con');
        $this->assertFalse($this->unit('DN')->canBeDeleted(), 'Goc cay');

        $empty = OrgUnit::factory()->under($this->unit('A-MN'), OrgUnitType::Store)->create();
        $this->assertTrue($empty->canBeDeleted());
        $empty->delete();
        $this->assertModelMissing($empty);

        $this->expectException(LogicException::class);
        $this->unit('A01')->delete();
    }

    public function test_owner_can_open_settings_page(): void
    {
        $this->actingAs($this->staff('chu@example.com'))
            ->get(ManageBusinessSettings::getUrl())
            ->assertOk()
            ->assertSee('Cài đặt vận hành');
    }

    public function test_manager_cannot_open_settings_page_without_permission(): void
    {
        $this->actingAs($this->staff('ql.chuoia@example.com'))
            ->get(ManageBusinessSettings::getUrl())
            ->assertForbidden();
    }

    public function test_staff_cannot_delete_own_account(): void
    {
        $cashier = $this->staff('thungan.a01@example.com');

        $this->actingAs($cashier)->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('data-test="delete-user-button"', false);

        Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser')
            ->assertForbidden();

        $this->assertModelExists($cashier);
        $this->assertTrue($cashier->assignments()->exists());
    }

    public function test_role_still_held_by_staff_cannot_be_deleted(): void
    {
        $this->assertFalse($this->role('Thu ngân')->delete());
        $this->assertFalse($this->role(Role::OWNER)->delete());
        $this->assertTrue($this->staff('thungan.a01@example.com')->assignments()->exists());

        $unused = Role::create(['name' => 'Tạm thời']);
        $this->assertTrue($unused->delete());

        // Nut xoa cua trang Vai tro (Shield) bao loi thay vi im lang.
        $this->actAs('chu@example.com', 'DN');
        Livewire::test(EditRole::class, ['record' => $this->role('Thu ngân')->getKey()])
            ->callAction(DeleteAction::class)
            ->assertNotified('Không xóa được: dữ liệu này đang được dùng.');
        $this->assertModelExists($this->role('Thu ngân'));
    }

    public function test_deactivated_staff_cannot_log_in_and_open_sessions_end(): void
    {
        $cashier = $this->staff('thungan.a01@example.com');
        $cashier->update(['is_active' => false]);

        $this->post(route('login.store'), ['email' => $cashier->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Phien dang mo tim lai nguoi dung qua provider nay moi request: tai khoan da tat thi khong con.
        $this->assertNull(Auth::createUserProvider('users')?->retrieveById($cashier->getKey()));
    }

    public function test_only_owner_manages_roles_even_with_role_permissions(): void
    {
        $this->role('Quản lý')->givePermissionTo([
            Permission::findOrCreate('ViewAny:Role', 'web'),
            Permission::findOrCreate('Update:Role', 'web'),
        ]);

        // Chu van vao duoc: xem SecurityTest::test_super_admin_can_open_roles_page.
        $this->actingAs($this->staff('ql.chuoia@example.com'))->get('/admin/shield/roles')->assertForbidden();
    }

    /**
     * NM-09 dot 2: User, OrgUnit doi mo-dun nhung model_has_roles, notifications, activity_log dang
     * luu san ten lop cu "App\Models\User". Relation::morphMap phai giu ten cu lam khoa de nguoi da
     * duoc phan cong truoc khi dori khong mat vai tro, va phan cong moi cung luu dung ten cu (dong bo
     * voi du lieu cu, khong phai chuyen doi mot lan).
     */
    public function test_phan_cong_giu_ten_lop_cu_cua_user_sau_khi_doi_mo_hinh(): void
    {
        $donVi = $this->unit('A01');
        $vaiTro = $this->role('Thu ngân');
        $nhanVien = User::factory()->create();

        DB::table('model_has_roles')->insert([
            'role_id' => $vaiTro->id,
            'model_type' => 'App\\Models\\User',
            'model_id' => $nhanVien->id,
            'org_unit_id' => $donVi->id,
        ]);

        $nhanVien->workAt($donVi);
        $this->assertTrue($nhanVien->hasRole($vaiTro));

        $moi = User::factory()->create();
        $moi->workAt($donVi);
        $moi->assignRole($vaiTro);

        $this->assertDatabaseHas('model_has_roles', ['model_id' => $moi->id, 'model_type' => 'App\\Models\\User']);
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

    /**
     * @return list<OrgUnit>
     */
    private function units(string ...$codes): array
    {
        return array_map(fn (string $code): OrgUnit => $this->unit($code), $codes);
    }

    private function role(string $name): Role
    {
        return Role::query()->with('permissions')->where('name', $name)->firstOrFail();
    }
}
