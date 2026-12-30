<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Filament\Pages\CaChoXacNhan;
use App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Dem ket khi dong ca va quan ly xac nhan (the QUAY-12).
 */
class DemKetTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    private CaLam $ca;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 1_000_000]);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0]);
        // thungan.a01 ban o A01; ql.a01 la Quan ly A01.
        $this->actingAs($this->thuNgan = $this->lamViec('thungan.a01@example.com', 'A01'));
        DB::table('ton_kho')->updateOrInsert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op], ['so_luong' => 20, 'gia_von_binh_quan' => 500]);
        $this->ca = app(CaLamViec::class)->mo($this->thuNgan, 1_000_000);
    }

    private function ban(int $so, string $hinhThuc = 'tien_mat', ?string $maCk = null): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => $so],
            'tong_da_xem' => $so * 1_000_000,
            'khoan_tra' => [['hinh_thuc' => $hinhThuc, 'so_tien' => $so * 1_000_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'ma_ck' => $maCk,
        ]);
    }

    private function dong(mixed $dem = 0): CaLam
    {
        return app(CaLamViec::class)->dong($this->thuNgan, $this->ca->id, $dem);
    }

    private function quanLy(string $ma = 'A01'): User
    {
        return $this->lamViec($ma === 'A01' ? 'ql.a01@example.com' : 'ql.chuoia@example.com', $ma);
    }

    private function biTuChoi(string $loai, callable $viec): void
    {
        try {
            $viec();
            $this->fail('Phải bị từ chối.');
        } catch (ValidationException|AuthorizationException $loi) {
            $this->assertInstanceOf($loai, $loi, $loi->getMessage());
        }
    }

    public function test_don_huy_don_tra_va_chuyen_khoan_van_ra_dung_so_du_kien(): void
    {
        $huy = $this->ban(2);
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $huy->id, 'Nhầm');
        $tra = $this->ban(3);
        app(TraHang::class)->tra($this->thuNgan, $tra->id, [$tra->chiTiet()->value('id') => 1], 'Đổi ý');
        app(DoiChieuTienVe::class)->nhan(1_000_000, 'TQAAAAAAAA', 'FT0001');
        $this->ban(1, 'chuyen_khoan', 'TQAAAAAAAA');
        $this->ban(1);

        // 1.000.000 + 2 huy 2 + 3 - 1 + 1; chuyen khoan khong vao ket.
        $ca = $this->dong(3_950_000);

        $this->assertSame([4_000_000, 3_950_000], [$ca->tien_mat_du_kien, $ca->tien_mat_dem_duoc]);
        $this->assertSame('Thiếu 50.000 ₫', CaLam::chenhLech($ca->tien_mat_du_kien, $ca->tien_mat_dem_duoc));
        $this->assertNull($ca->xac_nhan_luc);
        $this->assertSame('Chưa đếm', CaLam::chenhLech(null, null));
    }

    public function test_so_dem_sai_thi_ca_van_mo_va_ca_chua_dong_khong_xac_nhan_duoc(): void
    {
        foreach (['', '-1', 'abc', '1.5'] as $sai) {
            $this->biTuChoi(ValidationException::class, fn () => $this->dong($sai));
        }
        $this->assertNull($this->ca->refresh()->dong_luc);
        $this->biTuChoi(ValidationException::class, fn () => app(CaLamViec::class)->xacNhan($this->quanLy(), $this->ca->id));
    }

    public function test_chi_quan_ly_dung_pham_vi_xac_nhan_mot_lan(): void
    {
        $this->dong();
        $xacNhan = fn (User $ai) => app(CaLamViec::class)->xacNhan($ai, $this->ca->id);

        $this->biTuChoi(AuthorizationException::class, fn () => $xacNhan($this->thuNgan));
        $khac = $this->nhanVien('thukho.a01@example.com');
        $this->biTuChoi(AuthorizationException::class, fn () => $xacNhan($khac));

        $ql = $this->quanLy();
        $this->assertSame($ql->id, $xacNhan($ql)->nguoi_xac_nhan_id);
        $this->biTuChoi(ValidationException::class, fn () => $xacNhan($ql));
    }

    public function test_quan_ly_cua_hang_khac_khong_thay_va_mo_thang_cung_bi_chan(): void
    {
        $this->dong();
        $vaiTro = DB::table('roles')->where('name', 'Quản lý')->value('id');
        $khac = User::factory()->create();
        $khac->assignments()->create(['org_unit_id' => $this->donVi('B01'), 'role_id' => $vaiTro]);
        $this->actingAs($khac->workAt(OrgUnit::query()->where('code', 'B01')->firstOrFail()));

        Livewire::test(CaChoXacNhan::class)->assertCanNotSeeTableRecords([$this->ca]);
        $this->biTuChoi(AuthorizationException::class, fn () => app(CaLamViec::class)->xacNhan($khac, $this->ca->id));

        $this->actingAs($this->thuNgan);
        Livewire::test(CaChoXacNhan::class)->assertForbidden();
    }

    public function test_man_hinh_dem_ket_hien_thieu_truoc_khi_chot_va_quan_ly_xac_nhan(): void
    {
        $this->ban(3);

        Livewire::test(CaLamCuaToi::class)
            ->assertSee('4.000.000 ₫')
            ->set('demDuoc', '3.950.000')->assertSee('Thiếu 50.000 ₫')
            ->set('ghiChu', 'Đã đếm hai lần')
            ->mountAction(TestAction::make('dongCa')->arguments(['ca' => $this->ca->id]))
            ->assertMountedActionModalSee('Dự kiến 4.000.000 ₫. Thiếu 50.000 ₫.')
            ->callMountedAction()
            ->assertSee('Chờ quản lý xác nhận');

        $this->actingAs($this->quanLy());
        Livewire::test(CaChoXacNhan::class)
            ->assertCanSeeTableRecords([$this->ca])
            ->assertSee('Thiếu 50.000 ₫')->assertSee('Đã đếm hai lần')
            ->assertSee('Cửa hàng A01')->assertSee('Dự kiến 4.000.000 ₫')->assertSee('Đóng ')
            ->callAction(TestAction::make('xacNhan')->table($this->ca))
            ->assertCanNotSeeTableRecords([$this->ca]);
        $this->assertNotNull($this->ca->refresh()->xac_nhan_luc);
    }
}
