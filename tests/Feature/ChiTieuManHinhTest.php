<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Filament\Pages\ChiaChiTieuNhanVien;
use App\Modules\BaoCao\Filament\Pages\DatChiTieuCuaHang;
use App\Modules\BaoCao\Filament\Pages\DoanhSoCuaToi;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * BC-02: man hinh dat chi tieu cua hang, chia chi tieu nhan vien, va khoi % dat o Doanh so cua toi.
 */
class ChiTieuManHinhTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->travelTo('2026-12-23 05:00:00');
    }

    private function nguoi(string $email, string $tai): User
    {
        return User::query()->where('email', $email)->firstOrFail()->workAt($this->unit($tai));
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }

    public function test_cap_chuoi_dat_duoc_chi_tieu_cho_cua_hang_trong_chuoi(): void
    {
        $capChuoi = $this->nguoi('ql.chuoia@example.com', 'A');
        $a01 = $this->unit('A01');

        Livewire::actingAs($capChuoi)->test(DatChiTieuCuaHang::class)
            ->assertCanSeeTableRecords([$a01, $this->unit('A02'), $this->unit('A11')])
            ->callAction(TestAction::make('dat')->table($a01), ['so_tien' => 800_000_000]);

        $this->assertSame(800_000_000, BaoCaoBanHang::chiTieuCuaHang($a01, CarbonImmutable::now('Asia/Ho_Chi_Minh')));
    }

    public function test_khong_co_quyen_dat_chi_tieu_thi_bi_cam(): void
    {
        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');
        $this->actingAs($thuNgan)->get(DatChiTieuCuaHang::getUrl())->assertForbidden();
    }

    public function test_quan_ly_chia_chi_tieu_cho_nhan_vien_tai_cua_hang(): void
    {
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $this->unit('A01'), CarbonImmutable::now('Asia/Ho_Chi_Minh'), 100_000_000);
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        $thuNgan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();

        Livewire::actingAs($quanLyA01)->test(ChiaChiTieuNhanVien::class)
            ->assertCanSeeTableRecords([$thuNgan, $quanLyA01])
            ->callAction(TestAction::make('chia')->table($thuNgan), ['so_tien' => 60_000_000])
            ->assertNotified();

        $this->assertSame(60_000_000, BaoCaoBanHang::chiTieuCuaNguoiTaiCuaHang($thuNgan, $this->unit('A01'), CarbonImmutable::now('Asia/Ho_Chi_Minh')));
    }

    public function test_chia_vuot_chi_tieu_cua_hang_van_luu_nhung_canh_bao(): void
    {
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $this->unit('A01'), CarbonImmutable::now('Asia/Ho_Chi_Minh'), 100_000_000);
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        $thuNgan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();

        Livewire::actingAs($quanLyA01)->test(ChiaChiTieuNhanVien::class)
            ->set('donVi', (string) $this->unit('A01')->id)
            ->callAction(TestAction::make('chia')->table($thuNgan), ['so_tien' => 999_000_000])
            ->assertNotified('Đã lưu, nhưng tổng đã chia vượt chỉ tiêu cửa hàng');

        $this->assertSame(999_000_000, (int) DB::table('chi_tieu_thang')->where('nhan_vien_id', $thuNgan->id)->value('so_tien'));
    }

    public function test_so_tien_le_hoac_vuot_tran_bi_bao_loi_khong_ghi_dong(): void
    {
        $a01 = $this->unit('A01');
        foreach ([100.5, 2_000_000_000_000] as $soTien) {
            Livewire::actingAs($this->nguoi('chu@example.com', 'DN'))->test(DatChiTieuCuaHang::class)
                ->callAction(TestAction::make('dat')->table($a01), ['so_tien' => $soTien])->assertHasActionErrors(['so_tien']);
        }
        $this->assertSame(0, DB::table('chi_tieu_thang')->count());

        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $a01, CarbonImmutable::now('Asia/Ho_Chi_Minh'), 100_000_000);
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        $thuNgan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();

        foreach ([100.5, 2_000_000_000_000] as $soTien) {
            Livewire::actingAs($quanLyA01)->test(ChiaChiTieuNhanVien::class)
                ->callAction(TestAction::make('chia')->table($thuNgan), ['so_tien' => $soTien])->assertHasActionErrors(['so_tien']);
        }
        $this->assertNull(BaoCaoBanHang::chiTieuCuaNguoiTaiCuaHang($thuNgan, $a01, CarbonImmutable::now('Asia/Ho_Chi_Minh')));
    }

    public function test_nhan_vien_da_chuyen_di_van_hien_nhung_khong_con_nut_chia(): void
    {
        $a01 = $this->unit('A01');
        $thuNgan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        BaoCaoBanHang::chiaChiTieuChoNhanVien($this->nguoi('ql.a01@example.com', 'A01'), $a01, $thuNgan, CarbonImmutable::now('Asia/Ho_Chi_Minh'), 30_000_000);
        $thuNgan->assignments()->where('org_unit_id', $a01->id)->delete();

        Livewire::actingAs($this->nguoi('ql.a01@example.com', 'A01'))->test(ChiaChiTieuNhanVien::class)
            ->assertCanSeeTableRecords([$thuNgan])
            ->assertActionHidden(TestAction::make('chia')->table($thuNgan));
    }

    public function test_mo_cua_hang_ngoai_pham_vi_khong_thay_nhan_vien_hay_so_tien(): void
    {
        $b01 = $this->unit('B01');
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $b01, CarbonImmutable::now('Asia/Ho_Chi_Minh'), 100_000_000);
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');

        Livewire::actingAs($quanLyA01)->withQueryParams(['cua-hang' => (string) $b01->id])->test(ChiaChiTieuNhanVien::class)
            ->assertCountTableRecords(0)
            ->assertDontSee('100.000.000');
    }

    public function test_trang_doanh_so_cua_toi_hien_phan_tram_dat(): void
    {
        BaoCaoBanHang::datChiTieuCuaHang($this->nguoi('chu@example.com', 'DN'), $this->unit('A01'), CarbonImmutable::now('Asia/Ho_Chi_Minh'), 100_000_000);
        $quanLyA01 = $this->nguoi('ql.a01@example.com', 'A01');
        BaoCaoBanHang::chiaChiTieuChoNhanVien($quanLyA01, $this->unit('A01'), $quanLyA01, CarbonImmutable::now('Asia/Ho_Chi_Minh'), 50_000_000);

        $this->actingAs($quanLyA01)->get(DoanhSoCuaToi::getUrl())
            ->assertOk()
            ->assertSee('50.000.000')
            ->assertSee('Cửa hàng');
    }

    public function test_trang_doanh_so_cua_toi_chua_co_chi_tieu_hien_ro_khong_phai_0(): void
    {
        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');

        $this->actingAs($thuNgan)->get(DoanhSoCuaToi::getUrl())
            ->assertOk()
            ->assertSee('chưa được chia');
    }
}
