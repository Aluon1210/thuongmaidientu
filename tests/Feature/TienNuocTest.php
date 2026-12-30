<?php

namespace Tests\Feature;

use App\Actions\ChiNhaCungCap;
use App\Models\NhaCungCap;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\BaoCao\Filament\Pages\TongQuan;
use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\BaoCao\Filament\Widgets\SoLieuTongQuan;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Tien theo nuoc (OpenSpec da-quoc-gia, nhom 2): khong bao gio cong dong voi kip.
 */
class TienNuocTest extends TestCase
{
    use RefreshDatabase, TaoPhieuNhapHang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->travelTo('2026-12-23 05:00:00');
    }

    public function test_tien_hien_dung_ky_hieu_theo_don_vi(): void
    {
        $this->assertSame('1.250.000 ₫', TienIch::tien(1_250_000));
        $this->assertSame('1.250.000 ₭', TienIch::tien('1250000', OrgUnit::tienTeCua($this->unit('L01')->id)));
        $this->assertSame('-5.000 ₫', TienIch::tien(-5000, OrgUnit::tienTeCua($this->unit('DN')->id)));
    }

    public function test_chi_chon_duoc_nuoc_trong_pham_vi(): void
    {
        $vn = $this->unit('VN')->id;
        $la = $this->unit('LA')->id;

        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->assertSame([$vn], array_keys(PhamViTien::nuocThayDuoc($quanLy)));
        $this->assertSame($vn, PhamViTien::nuoc($quanLy, $la));
        Livewire::test(TongQuan::class)->assertActionDoesNotExist('nuoc_'.$la);

        session()->flush();
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->assertSame([$vn, $la], array_keys(PhamViTien::nuocThayDuoc($chu)));
        $this->assertSame($vn, PhamViTien::nuoc($chu));
        Livewire::test(TongQuan::class)->assertActionVisible('nuoc_'.$la)->callAction('nuoc_'.$la);
        $this->assertSame($la, PhamViTien::nuoc($chu));
        $this->assertSame('LAK', PhamViTien::tienTe($chu));

        // Phien con nho Lao, nhung nguoi chi thay Viet Nam thi van o Viet Nam.
        $this->assertSame($vn, PhamViTien::nuoc($this->lamViec('ql.a01@example.com', 'A01')));
    }

    public function test_bang_tong_quan_va_xep_hang_khong_cong_hai_dong_tien(): void
    {
        $this->don('A01', 550_000);
        $this->don('L01', 900_000);
        $chu = $this->lamViec('chu@example.com', 'DN');

        $this->assertSame('550.000 ₫', $this->doanhThu());
        Livewire::test(XepHangCuaHang::class)
            ->assertCanSeeTableRecords([$this->unit('A01')])->assertCanNotSeeTableRecords([$this->unit('L01')]);

        PhamViTien::nuoc($chu, $this->unit('LA')->id);
        $this->assertSame('900.000 ₭', $this->doanhThu());
        Livewire::test(XepHangCuaHang::class)
            ->assertCanSeeTableRecords([$this->unit('L01')])->assertCanNotSeeTableRecords([$this->unit('A01')]);

        DB::table('don_hang')->where('don_vi_id', $this->unit('L01')->id)->delete();
        $this->assertSame('0 ₭', $this->doanhThu());
    }

    public function test_cong_no_va_phieu_chi_tinh_rieng_tung_nuoc(): void
    {
        $ncc = NhaCungCap::query()->create(['ten' => 'Nhà cung cấp chung']);
        foreach (['A01' => 3000, 'L01' => 5000] as $ma => $tien) {
            $id = $this->phieuNhap($this->unit($ma)->id, User::query()->where('email', 'chu@example.com')->firstOrFail()->id, 'hoan_thanh');
            DB::table('phieu_nhap_hang')->where('id', $id)->update(['nha_cung_cap_id' => $ncc->id, 'tong_tien' => $tien]);
        }
        $no = fn (string $ma): int => (int) NhaCungCap::query()->kemCongNo($this->unit($ma)->id)->findOrFail($ncc->id)->getAttribute('con_no');
        $keToan = $this->lamViec('ketoan@example.com', 'DN');

        $this->assertSame([3000, 5000], [$no('VN'), $no('LA')]);

        PhamViTien::nuoc($keToan, $this->unit('LA')->id);
        app(ChiNhaCungCap::class)->ghi($keToan, [
            'nha_cung_cap_id' => $ncc->id, 'so_tien' => 2000, 'hinh_thuc' => 'chuyen_khoan',
            'ngay_chi' => now('Asia/Ho_Chi_Minh')->toDateString(),
        ]);

        $this->assertSame($this->unit('LA')->id, PhieuChiNhaCungCap::query()->firstOrFail()->don_vi_id);
        $this->assertSame([3000, 3000], [$no('VN'), $no('LA')]);
    }

    private function doanhThu(): ?string
    {
        $trang = Livewire::test(SoLieuTongQuan::class, ['pageFilters' => []])->assertOk();
        $o = (fn (): array => $this->getStats())->call($trang->instance());

        return collect($o)->first(fn (Stat $stat): bool => $stat->getLabel() === 'Doanh thu')?->getValue();
    }

    private function don(string $ma, int $tien): void
    {
        DB::table('don_hang')->insert([
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->unit($ma)->id,
            'tien_hang' => $tien, 'tong_tien' => $tien, 'hoan_thanh_luc' => '2026-12-10 03:00:00',
        ]);
    }

    private function lamViec(string $email, string $ma): User
    {
        $user = User::query()->where('email', $email)->firstOrFail();
        $this->actingAs($user->workAt($this->unit($ma)));

        return $user;
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where($ma === 'VN' ? 'ma_quoc_gia' : 'code', $ma)->firstOrFail();
    }
}
