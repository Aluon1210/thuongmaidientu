<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\ChotDonChoTraTien;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Filament\Pages\HoanTien;
use App\Modules\ThanhToan\Filament\Pages\TienVeChuaKhop;
use App\Modules\ThanhToan\Models\ThanhToan;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Tra truoc bang QR khi dat tren web (the WEB-03).
 */
class TraBangQrTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 500_000]);
        DB::table('org_units')->where('code', 'A02')->update(['latitude' => 21.0, 'longitude' => 105.8]);
        $this->datTaiKhoan('970436');
        $this->khach = User::factory()->create();
        $this->freezeSecond();
    }

    private function datTaiKhoan(?string $nganHang): void
    {
        $caiDat = app(BusinessSettings::class);
        $caiDat->nhan_tien_ngan_hang = $nganHang;
        $caiDat->nhan_tien_so_tai_khoan = '0011001234567';
        $caiDat->nhan_tien_chu_tai_khoan = 'CONG TY KHOI NGHIEP';
        $caiDat->save();
    }

    private function dat(): DonHang
    {
        cache()->flush();
        $id = app(DatHang::class)->handle($this->khach, [$this->op => 1], 21.0, 105.8,
            ['ten' => 'Khách', 'so_dien_thoai' => '0912345678', 'dia_chi' => '1 Phố Huế'], 500_000, true);

        return DonHang::query()->findOrFail($id);
    }

    private function nhan(DonHang $don, int $soTien = 500_000, string $ma = 'FT0001'): void
    {
        app(DoiChieuTienVe::class)->nhan($soTien, 'CK '.$don->ma(), $ma);
    }

    private function quanLy(): User
    {
        return $this->lamViec('ql.a01@example.com', 'A02');
    }

    private function keToan(): User
    {
        $chu = User::query()->whereHas('assignments.role', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail();
        $chu->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
        $this->actingAs($chu);

        return $chu;
    }

    public function test_don_chua_tra_khong_hien_o_cua_hang_tien_ve_du_moi_hien_va_bao(): void
    {
        $don = $this->dat();
        $ql = $this->quanLy();

        $this->assertSame('cho_tra_tien', $don->trang_thai);
        $this->assertFalse(DonHang::query()->trucTuyenThayDuoc($ql)->whereKey($don->id)->exists());
        $this->assertFalse($ql->can('view', $don));
        $this->assertSame(0, DB::table('notifications')->count());
        $this->assertSame(0, DB::table('thanh_toan')->count());

        $this->nhan($don);

        $this->assertSame('cho_xac_nhan', $don->refresh()->trang_thai);
        $this->assertTrue(DonHang::query()->trucTuyenThayDuoc($ql)->whereKey($don->id)->exists());
        $this->assertGreaterThan(0, DB::table('notifications')->count());
        $this->assertSame(500_000, $don->daTraTruoc());
        $this->assertSame(0, DB::table('thanh_toan')->where('hinh_thuc', 'thu_ho')->count());
    }

    public function test_tien_thieu_khong_chot_qua_han_thi_het_hieu_luc(): void
    {
        $don = $this->dat();
        $this->nhan($don, 499_000);
        $this->assertSame('cho_tra_tien', $don->refresh()->trang_thai);

        $this->travel(DonHang::PHUT_CHO_TRA * 60 + 1)->seconds();
        $this->artisan('don-hang:het-han-qr')->assertSuccessful();

        $this->assertSame('het_han', $don->refresh()->trang_thai);
        $this->assertFalse($this->quanLy()->can('view', $don));
    }

    public function test_tien_ve_dung_giay_het_han_chi_ra_mot_ket_qua(): void
    {
        $don = $this->dat();
        $this->travel(DonHang::PHUT_CHO_TRA * 60)->seconds();

        app(ChotDonChoTraTien::class)->chot($don->id);
        $this->assertSame('cho_tra_tien', $don->refresh()->trang_thai);
        $this->nhan($don);
        $this->travel(1)->minutes();
        app(ChotDonChoTraTien::class)->chot($don->id);

        $this->assertSame('cho_xac_nhan', $don->refresh()->trang_thai);
        $this->assertSame(1, DB::table('thanh_toan')->count());
    }

    public function test_tien_ve_muon_khong_song_lai_va_bao_van_phong(): void
    {
        $don = $this->dat();
        $this->travel(DonHang::PHUT_CHO_TRA * 60 + 1)->seconds();
        $this->nhan($don);

        $this->assertSame('het_han', $don->refresh()->trang_thai);
        $this->assertNull(DB::table('tien_ve')->value('don_hang_id'));
        $this->assertSame(0, DB::table('thanh_toan')->count());
        $this->assertStringContainsString('Ti', (string) DB::table('notifications')->value('data'));
    }

    public function test_het_hang_luc_tien_ve_thi_bao_van_phong(): void
    {
        $don = $this->dat();
        DB::table('ton_kho')->update(['so_luong' => 0]);
        DB::table('notifications')->delete();
        $this->nhan($don);

        $this->assertSame('cho_xac_nhan', $don->refresh()->trang_thai);
        $this->assertGreaterThan(1, DB::table('notifications')->count());
    }

    public function test_huy_don_da_tra_tao_mot_khoan_hoan_duyet_mot_lan(): void
    {
        $don = $this->dat();
        $this->nhan($don);
        app(XuLyDonHang::class)->khachHuy($don->refresh(), $this->khach);

        $khoan = ThanhToan::query()->where('so_tien', '<', 0)->sole();
        $this->assertSame([-500_000, 'cho_thanh_toan'], [(int) $khoan->so_tien, $khoan->trang_thai]);
        $this->assertTrue($don->choHoan());

        $this->actingAs($this->quanLy());
        $this->assertFalse(HoanTien::canAccess());

        $chu = $this->keToan();
        Livewire::test(HoanTien::class)->assertCanSeeTableRecords([$khoan])
            ->callAction(TestAction::make('daHoan')->table($khoan), ['ma_giao_dich' => 'hoan01'])
            ->assertHasNoFormErrors()
            ->assertCanNotSeeTableRecords([$khoan]);

        $this->assertSame(['da_thanh_toan', 'HOAN01', $chu->id], [$khoan->refresh()->trang_thai, $khoan->getAttribute('ma_giao_dich'), (int) $khoan->getAttribute('nguoi_thu_id')]);
        $this->assertFalse($don->choHoan());
    }

    public function test_huy_don_tra_khi_nhan_khong_tao_khoan_hoan(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        app(XuLyDonHang::class)->huy($don, $this->quanLy(), 'Hết hàng');

        $this->assertSame(0, DB::table('thanh_toan')->where('so_tien', '<', 0)->count());
    }

    public function test_ke_toan_nhap_tay_tien_ve_thi_don_chot(): void
    {
        $don = $this->dat();
        $this->keToan();
        Livewire::test(TienVeChuaKhop::class)
            ->callAction('nhapTien', ['so_tien' => 500_000, 'noi_dung' => $don->ma(), 'ma_giao_dich' => 'FT0009'])
            ->assertHasNoFormErrors();

        $this->assertSame('cho_xac_nhan', $don->refresh()->trang_thai);
    }

    public function test_chua_dat_tai_khoan_thi_khong_chon_duoc_qr(): void
    {
        $this->datTaiKhoan(null);
        $this->expectException(ValidationException::class);
        $this->dat();
    }

    public function test_trang_khach_dat_qr_hien_ma_va_nguoi_khac_khong_xem_duoc(): void
    {
        NoiGiao::chon(166);
        GioHang::them($this->op);
        $this->actingAs($this->khach);
        Livewire::test('pages::gio-hang')->assertSee('Chuyển khoản QR')
            ->set('cachTra', 'qr')->set('ten', 'Khách')->set('so_dien_thoai', '0912345678')->set('dia_chi', '1 Phố Huế')
            ->call('datHang')->assertHasNoErrors();

        $don = DonHang::query()->sole();
        Livewire::test('pages::chi-tiet-don', ['don' => $don->id])
            ->assertSee('Quét mã để trả')->assertSee($don->ma())->assertSee('0011001234567');

        $this->actingAs(User::factory()->create())->get(route('don-hang.xem', $don->id))->assertNotFound();
    }
}
