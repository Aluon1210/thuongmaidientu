<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** VH-14: trang khong duoc bao trinh duyet khach tai phong chu tu dich vu ngoai. */
class PhongChuTuMayChuTest extends TestCase
{
    use RefreshDatabase;

    public function test_khong_trang_nao_tai_phong_tu_dich_vu_ngoai(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);

        $trang = [$this->get('/'), $this->get('/login')];
        $this->actingAs(User::query()->where('email', 'chu@example.com')->firstOrFail());
        $trang[] = $this->get('/admin');
        // VH-15: bang dieu khien dung phong co chu Viet, khong con Instrument Sans.
        $trang[] = $this->get('/dashboard')->assertSee('be-vietnam-pro', false)->assertDontSee('instrument-sans', false);

        foreach ($trang as $phanHoi) {
            $phanHoi->assertOk()
                ->assertDontSee('fonts.bunny.net', false)
                ->assertDontSee('fonts.googleapis.com', false);
        }
    }
}
