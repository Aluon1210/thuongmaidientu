<?php

namespace Tests\Feature;

use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\BaoCao\Filament\Pages\DatQuyTacHoaHong;
use App\Modules\BaoCao\Models\QuyTacHoaHong;
use App\Modules\BaoCao\Support\KieuHoaHong;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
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

    public function test_nhom_con_hien_muc_ke_thua_tu_nhom_cha(): void
    {
        $chu = $this->nguoi('chu@example.com', 'DN');
        $cha = NhomHang::query()->create(['ten' => 'Cha man hinh']);
        $con = NhomHang::query()->create(['ten' => 'Con man hinh', 'nhom_cha_id' => $cha->id]);
        QuyTacHoaHong::dat($chu, $cha, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::now('Asia/Ho_Chi_Minh'));

        Livewire::actingAs($chu)->test(DatQuyTacHoaHong::class)
            ->set('tableRecordsPerPage', 'all')
            ->assertSee('5,00% (theo Cha man hinh)');
    }

    public function test_hop_dat_rieng_cho_san_pham_hien_dung_muc_dang_ap_dung(): void
    {
        $chu = $this->nguoi('chu@example.com', 'DN');
        $nhom = NhomHang::query()->firstOrFail();
        $sanPham = SanPham::query()->create(['ten' => 'SP man hinh', 'duong_dan' => 'sp-man-hinh', 'nhom_hang_id' => $nhom->id]);
        QuyTacHoaHong::dat($chu, $nhom, null, KieuHoaHong::PhanTram, 500, CarbonImmutable::now('Asia/Ho_Chi_Minh'));

        Livewire::actingAs($chu)->test(DatQuyTacHoaHong::class)
            ->call('mountAction', 'dat_san_pham', [], ['table' => true])
            ->setActionData(['san_pham_id' => $sanPham->id])
            ->assertMountedActionModalSee('5,00% (theo nhóm '.$nhom->ten.')');
    }
}
