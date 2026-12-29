<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Moi diem vao nap bo chon, the cau hinh va tep ma dung mot lan; tat co thi khong nap gi.
class NgonNguTichHopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    /** @return list<array{string, bool}> */
    private function diemVao(): array
    {
        return [['/', false], ['/cua-hang', false], ['/login', false], ['/tai-khoan', true], ['/settings/profile', true], ['/admin', true]];
    }

    private function dangNhap(): void
    {
        $this->actingAs(User::query()->where('email', 'thungan.a01@example.com')->firstOrFail()
            ->workAt(OrgUnit::query()->where('code', 'A01')->firstOrFail()));
    }

    public function test_moi_diem_vao_nap_bo_chon_dung_mot_lan(): void
    {
        config(['ngon-ngu.bat' => true]);
        foreach ($this->diemVao() as [$duongDan, $canDangNhap]) {
            if ($canDangNhap) {
                $this->dangNhap();
            }
            $html = $this->get($duongDan)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'name="ngon-ngu"'), "the cau hinh o {$duongDan}");
            // Trang quan tri co hai ban (VH-18): tren thanh va trong menu tai khoan, moi be rong chi hien mot ban.
            $this->assertSame($duongDan === '/admin' ? 2 : 1, substr_count($html, 'class="nn" data-ngon-ngu'), "bo chon o {$duongDan}");
            $this->assertSame(1, preg_match_all('/<script[^>]+ngon-ngu[^>]*\.js/', $html), "tep ma o {$duongDan}");
        }
    }

    public function test_tat_co_thi_khong_nap_gi(): void
    {
        config(['ngon-ngu.bat' => false]);
        foreach ($this->diemVao() as [$duongDan, $canDangNhap]) {
            if ($canDangNhap) {
                $this->dangNhap();
            }
            $this->get($duongDan)->assertOk()
                ->assertDontSee('name="ngon-ngu"', false)
                ->assertDontSee('data-ngon-ngu', false);
        }
    }
}
