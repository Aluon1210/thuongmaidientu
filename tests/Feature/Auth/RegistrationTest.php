<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'test@example.com',
            'so_dien_thoai' => '+84 912 345 678',
            'dia_chi' => '1 Cầu Giấy, Hà Nội',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'so_dien_thoai' => '0912345678', 'dia_chi' => '1 Cầu Giấy, Hà Nội']);
    }

    public function test_dang_ky_thieu_so_dien_thoai_hoac_dia_chi_thi_bi_tu_choi(): void
    {
        $this->post(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'test@example.com',
            'so_dien_thoai' => '123',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['so_dien_thoai', 'dia_chi']);

        $this->assertGuest();
    }
}
