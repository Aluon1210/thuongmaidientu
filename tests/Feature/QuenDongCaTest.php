<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\DuyetGiamGia;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BanTaiQuay\Filament\Pages\CaChoXacNhan;
use App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi;
use App\Modules\BanTaiQuay\Filament\Pages\DonTrongCa;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Ca mo tu ngay truoc (gio Viet Nam) khong ban, khong thu, khong hoan tien.
 */
class QuenDongCaTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 100_000]);
        DB::table('san_pham')->whereIn('id', DB::table('bien_the')->where('id', $this->op)->select('san_pham_id'))->update(['so_thang_bao_hanh' => 0]);
        // 22 gio Viet Nam: con hai tieng nua sang ngay, trong khi UTC van cung ngay.
        $this->travelTo(Carbon::parse('2026-12-27 22:00', 'Asia/Ho_Chi_Minh')->utc());
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
    }

    private function ban(): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 1],
            'tong_da_xem' => 100_000,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 100_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);
    }

    private function moCa(): CaLam
    {
        return app(CaLamViec::class)->mo($this->thuNgan, 0);
    }

    private function sangNgay(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 00:05', 'Asia/Ho_Chi_Minh')->utc());
    }

    /** @return array<int, int> */
    private function so(): array
    {
        return [DB::table('don_hang')->count(), DB::table('thanh_toan')->count(), $this->ton('A02', $this->op)];
    }

    public function test_qua_nua_dem_thi_khong_ban_tra_huy_duoc_dong_ca_mo_ca_moi_thi_ban_lai(): void
    {
        $ca = $this->moCa();
        $don = $this->ban();
        $dong = DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->value('id');
        $truoc = $this->so();
        $this->sangNgay();

        $nhac = 'Ca mở từ ngày 27/12 chưa đóng. Đóng ca cũ rồi mở ca mới để';
        $this->assertTuChoi('ca', $nhac.' bán tiếp.', fn () => $this->ban());
        $this->assertTuChoi('ca', $nhac, fn () => app(DuyetGiamGia::class)->gui($this->thuNgan, [$this->op => 1], '90000', 'tien', 'Thử'));
        $this->assertTuChoi('ca', $nhac.' trả hàng.', fn () => app(TraHang::class)->xem($this->thuNgan, $don->id));
        $this->assertTuChoi('ca', $nhac.' trả hàng.', fn () => app(TraHang::class)->tra($this->thuNgan, $don->id, [$dong => 1], 'Lỗi'));
        $this->assertTuChoi('don', 'mở từ ngày 27/12', fn () => app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don->id, 'Nhầm'));
        $this->assertSame($truoc, $this->so());

        app(CaLamViec::class)->dong($this->thuNgan, $ca->id, 100_000);
        $this->moCa();
        $this->assertSame('hoan_thanh', $this->ban()->trang_thai);
        // Don cua ca cu gio tra duoc bang tien cua ca moi.
        $this->assertSame(-100_000, (int) app(TraHang::class)->tra($this->thuNgan, $don->id, [$dong => 1], 'Lỗi')->tong_tien);
    }

    public function test_man_hinh_nhac_dong_ca_va_khong_cho_thu_tien(): void
    {
        Filament::setCurrentPanel('admin');
        $this->moCa();
        $trang = Livewire::test(BanHang::class)->call('tang', $this->op)->assertSee('Thu tiền')->assertDontSee('Đóng ca cũ');
        $don = $this->ban();
        $this->sangNgay();
        $truoc = $this->so();

        // Man hinh mo san tu truoc 0 gio: bam thu tien van bi may chu tu choi.
        $trang->set('tienKhachDua', '100000')->call('thuTien', 100_000)
            ->assertHasErrors('ca')
            ->assertSee('Ca mở từ ngày 27/12 chưa đóng')
            ->assertSee('Đóng ca cũ')
            ->assertDontSeeHtml('$wire.thuTien(');
        $this->assertSame($truoc, $this->so());

        Livewire::test(CaLamCuaToi::class)->assertSee('Ca mở từ ngày 27/12 chưa đóng');
        Livewire::test(DonTrongCa::class)->assertSee($don->ma())->assertSee('Đóng ca cũ')->assertDontSee('Hủy đơn');
    }

    public function test_nguoi_duyet_thay_ca_quen_dong_trong_pham_vi_va_khong_xac_nhan_duoc(): void
    {
        Filament::setCurrentPanel('admin');
        $cu = app(CaLamViec::class)->mo($this->thuNgan = $this->lamViec('thungan.a01@example.com', 'A01'), 0);
        $this->sangNgay();
        $moi = app(CaLamViec::class)->mo($this->lamViec('ql.a01@example.com', 'A02'), 0);

        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));
        Livewire::test(CaChoXacNhan::class)
            ->assertCanSeeTableRecords([$cu])
            ->assertCanNotSeeTableRecords([$moi])
            ->assertSee('Quên đóng')->assertSee($cu->mo_luc->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'))
            ->assertActionHidden(TestAction::make('xacNhan')->table($cu));

        // Quan ly cua hang khac khong thay.
        $khac = User::factory()->create();
        $khac->assignments()->create(['org_unit_id' => $this->donVi('B01'), 'role_id' => DB::table('roles')->where('name', 'Quản lý')->value('id')]);
        $this->actingAs($khac->workAt(OrgUnit::query()->findOrFail($this->donVi('B01'))));
        Livewire::test(CaChoXacNhan::class)->assertCanNotSeeTableRecords([$cu, $moi]);
    }

    private function assertTuChoi(string $o, string $chua, \Closure $viec): void
    {
        try {
            $viec();
            $this->fail("Phải báo lỗi ở {$o}.");
        } catch (ValidationException $loi) {
            $this->assertStringContainsString($chua, $loi->errors()[$o][0] ?? '');
        }
    }
}
