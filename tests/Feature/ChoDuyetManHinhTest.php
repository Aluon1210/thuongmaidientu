<?php

namespace Tests\Feature;

use App\Filament\Pages\PhieuChoDuyet;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\PhieuNhapHang;
use App\Support\ChoDuyet;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Man hinh phieu cho duyet (KHO-07). Ai thay phieu nao da co o ChoDuyetTest; chuong o test man hinh cua tung loai phieu.
 */
class ChoDuyetManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen, TaoPhieuNhapHang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_thay_phieu_dem_va_mo_duoc_nguoi_khong_co_quyen_duyet_thi_bi_chan(): void
    {
        $id = $this->phieuNhap($this->donVi('A01'), $this->nhanVien('thukho.a01@example.com')->id);
        $this->actingAs($this->lamViec('chu@example.com', 'DN'));

        $this->assertSame('1', PhieuChoDuyet::getNavigationBadge());
        Livewire::test(PhieuChoDuyet::class)
            ->loadTable()
            ->assertSee(['Nhập hàng', '#'.$id])
            ->assertSeeHtml(PhieuNhapHangResource::getUrl('view', ['record' => $id]));

        $this->flushSession();
        $this->actingAs($this->lamViec('thukho.a01@example.com', 'A01'));
        Livewire::test(PhieuChoDuyet::class)->assertForbidden();
    }

    public function test_gui_chuong_loi_thi_khong_nem_ra(): void
    {
        $phieu = PhieuNhapHang::query()->findOrFail($this->phieuNhap($this->donVi('A01'), $this->nhanVien('thukho.a01@example.com')->id));
        Notification::shouldReceive('sendNow')->once()->andThrow(new RuntimeException('hong'));

        ChoDuyet::bao($phieu);

        $this->assertSame('cho_duyet', $phieu->refresh()->trang_thai);
    }
}
