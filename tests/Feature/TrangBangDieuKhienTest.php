<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrangBangDieuKhienTest extends TestCase
{
    use RefreshDatabase;

    public function test_nhan_vien_o_trang_ho_so_duoc_dan_ve_trang_quan_tri(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $user = User::where('email', 'thungan.a01@example.com')->firstOrFail();

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('href="'.route('filament.admin.pages.dashboard').'"', false)
            ->assertDontSee('href="'.route('dashboard').'"', false);
    }

    public function test_khach_khong_bi_dan_vao_trang_quan_tri(): void
    {
        $this->actingAs(User::factory()->create())->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('href="'.route('tai-khoan').'"', false)
            ->assertDontSee('href="'.route('filament.admin.pages.dashboard').'"', false);
    }
}
