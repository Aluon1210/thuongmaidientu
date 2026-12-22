<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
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
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'super_admin']));

        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_super_admin_can_open_roles_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'super_admin']));

        $this->actingAs($user)->get('/admin/shield/roles')->assertOk();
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
}
