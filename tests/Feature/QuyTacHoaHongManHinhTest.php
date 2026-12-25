<?php

namespace Tests\Feature;

use App\Models\NhomHang;
use App\Modules\BaoCao\Filament\Pages\DatQuyTacHoaHong;
use App\Modules\BaoCao\Models\QuyTacHoaHong;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * BC-07: man hinh dat quy tac hoa hong, chi Chu mo va dat duoc.
 */
class QuyTacHoaHongManHinhTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->travelTo('2026-12-26 05:00:00');
    }

    private function nguoi(string $email, string $tai): User
    {
        return User::query()->where('email', $email)->firstOrFail()->workAt(OrgUnit::query()->where('code', $tai)->firstOrFail());
    }

    public function test_chu_dat_muc_qua_man_hinh(): void
    {
        $chu = $this->nguoi('chu@example.com', 'DN');
        $nhom = NhomHang::query()->firstOrFail();

        Livewire::actingAs($chu)->test(DatQuyTacHoaHong::class)
            ->assertCanSeeTableRecords([$nhom])
            ->callAction(TestAction::make('dat')->table($nhom), ['kieu' => 'phan_tram', 'phan_tram' => '5', 'ap_dung_tu' => '2026-12-26']);

        $this->assertSame(500, QuyTacHoaHong::query()->where('nhom_hang_id', $nhom->id)->sole()->muc);
    }

    public function test_nguoi_khong_phai_chu_mo_thang_trang_bi_cam(): void
    {
        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');

        $this->actingAs($quanLy)->get(DatQuyTacHoaHong::getUrl())->assertForbidden();
    }
}
