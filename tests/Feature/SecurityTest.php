<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_role_cannot_open_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_super_admin_can_open_admin_panel(): void
    {
        $this->actingAs($this->owner())->get('/admin')->assertOk();
    }

    public function test_super_admin_can_open_roles_page(): void
    {
        $this->actingAs($this->owner())->get('/admin/shield/roles')->assertOk();
    }

    public function test_dang_nhap_quan_tri_dung_chung_trang_va_khong_bo_qua_lop_thu_hai(): void
    {
        $chu = $this->owner();
        $dangNhap = ['email' => $chu->email, 'password' => 'password'];

        // Duong dan cu van dung duoc, dang nhap xong ve dung trang quan tri.
        $this->get('/admin/login')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect(route('login'));
        $this->post(route('login.store'), $dangNhap)->assertRedirect(url('/admin'));
        $this->post(route('logout'));

        $chu->forceFill(['two_factor_secret' => encrypt('bi-mat'), 'two_factor_confirmed_at' => now()])->save();
        $this->post(route('login.store'), $dangNhap)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_doi_mat_khau_thi_may_khac_bi_dang_xuat(): void
    {
        $khach = User::factory()->create();
        $this->post(route('login.store'), ['email' => $khach->email, 'password' => 'password']);
        $this->get(route('tai-khoan'))->assertOk();

        // Mat khau doi o may khac; phien nay doc lai nguoi dung nhu mot yeu cau moi.
        $khach->update(['password' => 'mat-khau-moi']);
        Auth::forgetGuards();

        $this->get(route('tai-khoan'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_register_form_has_honeypot_fields(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('my_name', false)
            ->assertSee('valid_from', false);
    }

    /**
     * Chu doanh nghiep = vai tro super_admin, phan cong o goc cay (migration tao san goc).
     */
    private function owner(): User
    {
        $user = User::factory()->create();
        $user->assignments()->create([
            'org_unit_id' => OrgUnit::query()->whereNull('parent_id')->value('id'),
            'role_id' => Role::findOrCreate(Role::OWNER, 'web')->id,
        ]);

        return $user;
    }
}
