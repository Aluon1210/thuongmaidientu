<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi;
use App\Modules\BanTaiQuay\Models\CaLam;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh mo va dong ca (QUAY-01). Luat mo, dong da co o CaLamTest.
 */
class CaLamManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** @return Testable<CaLamCuaToi> */
    private function trang(string $email, string $ma): Testable
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->flushSession();
        $this->actingAs($nguoi);

        return Livewire::test(CaLamCuaToi::class);
    }

    private function dongCa(int $ca): TestAction
    {
        return TestAction::make('dongCa')->arguments(['ca' => $ca]);
    }

    public function test_mo_ca_go_co_dau_cham_roi_dong_sau_khi_hoi_lai(): void
    {
        $this->travelTo('2026-12-24 01:05:00');

        $trang = $this->trang('thungan.a01@example.com', 'A01')
            ->assertSee(['Mở ca ở', 'Cửa hàng A01'])
            ->set('tienDauCa', '500.000')
            ->call('mo')
            ->assertHasNoErrors()
            ->assertSee(['08:05 24/12/2026', '500.000 ₫']);

        $ca = CaLam::query()->sole();
        $this->assertSame(500000, $ca->tien_dau_ca);

        $trang->set('demDuoc', '500.000')->mountAction($this->dongCa($ca->id))->assertMountedActionModalSee('Đóng ca?');
        $this->assertNull($ca->refresh()->dong_luc);
        $trang->callMountedAction()->assertNotified('Đã đóng ca.')->assertSee(['Mở ca ở', 'Cửa hàng A01']);
        $this->assertNotNull($ca->refresh()->dong_luc);

        $trang->callAction($this->dongCa($ca->id));
    }

    public function test_tien_sai_va_ca_thu_hai_bi_tu_choi(): void
    {
        $trang = $this->trang('thungan.a01@example.com', 'A01');

        foreach (['', '-5', '1,5', '12.34', 'abc'] as $sai) {
            $trang->set('tienDauCa', $sai)->call('mo')->assertHasErrors(['tien_dau_ca']);
        }
        $this->assertSame(0, CaLam::query()->count());

        $trang->set('tienDauCa', '0')->call('mo')->set('tienDauCa', '1000')->call('mo')->assertHasErrors(['ca']);
        $this->assertSame(1, CaLam::query()->count());
    }

    public function test_ca_o_cua_hang_khac_thi_noi_ro_va_dong_duoc(): void
    {
        $this->nhanVien('thungan.a01@example.com')->assignments()->create([
            'org_unit_id' => $this->donVi('A02'),
            'role_id' => DB::table('roles')->where('name', 'Thu ngân')->value('id'),
        ]);
        $this->trang('thungan.a01@example.com', 'A01')->set('tienDauCa', '1000')->call('mo');
        $ca = CaLam::query()->sole();

        $this->trang('thungan.a01@example.com', 'A02')
            ->assertSeeInOrder(['Ca này mở ở', 'Cửa hàng A01', 'không phải nơi bạn đang làm'])
            ->assertDontSeeHtml('wire:submit="mo"')
            ->set('demDuoc', '1000')
            ->callAction($this->dongCa($ca->id))
            ->assertSee(['Mở ca ở', 'Cửa hàng A02']);
        $this->assertNotNull($ca->refresh()->dong_luc);
    }

    public function test_khong_phai_cua_hang_thi_khong_mo_duoc_khong_co_quyen_thi_bi_chan(): void
    {
        $this->trang('chu@example.com', 'DN')
            ->assertSee('Chuyển sang cửa hàng')
            ->assertDontSeeHtml('wire:submit="mo"');

        $this->trang('thukho.a01@example.com', 'A01')->assertForbidden();
    }
}
