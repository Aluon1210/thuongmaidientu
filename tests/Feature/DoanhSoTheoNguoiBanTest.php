<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Filament\Pages\DoanhSoCuaToi;
use App\Modules\BaoCao\Filament\Pages\DoanhSoNhanVien;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * BC-01: doanh so tung nguoi ban. Don tai quay da hoan thanh, da tru hang tra (don_goc_id tru vao
 * nguoi ban cua don GOC, chuc nang doi tra chua co nen dung du lieu dung tay).
 */
class DoanhSoTheoNguoiBanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->travelTo('2026-12-23 05:00:00');
    }

    private function nguoi(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }

    /** @return int id don */
    private function don(User $nguoiBan, int $tongTien, string $luc, string $trangThai = 'hoan_thanh', string $kenh = 'tai_quay', ?int $donGoc = null): int
    {
        return DB::table('don_hang')->insertGetId([
            'kenh' => $kenh, 'trang_thai' => $trangThai, 'don_vi_id' => $this->unit('A01')->id,
            'don_goc_id' => $donGoc, 'nguoi_ban_id' => $nguoiBan->id,
            'tien_hang' => $tongTien, 'tong_tien' => $tongTien, 'hoan_thanh_luc' => $luc,
        ]);
    }

    public function test_tong_tien_thuc_thu_theo_nguoi_ban_tru_don_huy_va_kenh_khac(): void
    {
        $a = $this->nguoi('thungan.a01@example.com');
        $b = $this->nguoi('ql.a01@example.com');
        $this->don($a, 100_000, '2026-12-10 03:00:00');
        $this->don($a, 200_000, '2026-12-11 03:00:00');
        $this->don($a, 999_000, '2026-12-10 03:00:00', trangThai: 'da_huy');
        $this->don($a, 999_000, '2026-12-10 03:00:00', kenh: 'truc_tuyen');
        $this->don($b, 50_000, '2026-12-10 03:00:00');

        $bang = BaoCaoBanHang::theoNguoiBan(BaoCaoBanHang::donHoanThanh(['ky' => 'thang-nay']), User::query())
            ->orderBy('users.id')->get();

        $cuaA = $bang->firstWhere('id', $a->id);
        $cuaB = $bang->firstWhere('id', $b->id);
        $this->assertSame(2, (int) $cuaA['so_don']);
        $this->assertSame(300_000, (int) $cuaA['tien']);
        $this->assertSame(1, (int) $cuaB['so_don']);
        $this->assertSame(50_000, (int) $cuaB['tien']);
    }

    public function test_don_tra_tru_vao_nguoi_ban_cua_don_goc_khong_phai_nguoi_xu_ly_tra(): void
    {
        $banGoc = $this->nguoi('thungan.a01@example.com');
        $xuLyTra = $this->nguoi('ql.a01@example.com');
        $goc = $this->don($banGoc, 500_000, '2026-12-05 03:00:00');
        // Don tra: nguoi_ban_id la nguoi xu ly tra (khac nguoi ban goc), nhung phai tru vao $banGoc.
        $this->don($xuLyTra, -200_000, '2026-12-10 03:00:00', donGoc: $goc);

        $bang = BaoCaoBanHang::theoNguoiBan(BaoCaoBanHang::donHoanThanh(['ky' => 'thang-nay']), User::query())
            ->orderBy('users.id')->get();

        $cuaBanGoc = $bang->firstWhere('id', $banGoc->id);
        $cuaXuLy = $bang->firstWhere('id', $xuLyTra->id);
        // Don tra khong tinh vao so don (chi tru tien), van cua nguoi ban goc.
        $this->assertSame(1, (int) $cuaBanGoc['so_don']);
        $this->assertSame(300_000, (int) $cuaBanGoc['tien']);
        $this->assertSame(0, (int) $cuaXuLy['so_don']);
        $this->assertSame(0, (int) $cuaXuLy['tien']);
    }

    public function test_trang_doanh_so_cua_toi_chi_loc_theo_nguoi_dang_nhap(): void
    {
        $toi = $this->nguoi('thungan.a01@example.com');
        $khac = $this->nguoi('ql.a01@example.com');
        $this->don($toi, 150_000, '2026-12-10 03:00:00');
        $this->don($khac, 999_000, '2026-12-10 03:00:00');

        $this->actingAs($toi->workAt($this->unit('A01')));
        Livewire::test(DoanhSoCuaToi::class)->assertOk()
            ->assertSee('150.000 ₫')->assertDontSee('999.000 ₫');
    }

    public function test_chi_quan_ly_co_quyen_moi_thay_bang_theo_nhan_vien(): void
    {
        $quanLy = $this->nguoi('ql.a01@example.com')->workAt($this->unit('A01'));
        $thuNgan = $this->nguoi('thungan.a01@example.com')->workAt($this->unit('A01'));

        $this->actingAs($quanLy);
        $this->assertTrue(DoanhSoNhanVien::canAccess());
        Livewire::test(DoanhSoNhanVien::class)->assertOk()->assertCanSeeTableRecords([$thuNgan, $quanLy]);

        $this->actingAs($thuNgan);
        $this->assertFalse(DoanhSoNhanVien::canAccess());
        Livewire::test(DoanhSoNhanVien::class)->assertForbidden();
    }

    /** Thẻ: tổng phải bằng doanh thu đơn quầy của cửa hàng, kể cả người bán ở hai nơi hoặc đã nghỉ. */
    public function test_bang_quan_ly_chi_tinh_don_trong_pham_vi_va_gom_nguoi_da_nghi(): void
    {
        $quanLyA01 = $this->nguoi('ql.a01@example.com')->workAt($this->unit('A01'));
        $thuNganA01 = $this->nguoi('thungan.a01@example.com');

        // Ban o ca hai cua hang: chi phan ban o A01 duoc tinh vao bang cua quan ly A01.
        $this->don($thuNganA01, 100_000, '2026-12-10 03:00:00');
        $donNgoaiPhamVi = $this->don($thuNganA01, 777_000, '2026-12-10 03:00:00');
        DB::table('don_hang')->where('id', $donNgoaiPhamVi)->update(['don_vi_id' => $this->unit('A02')->id]);

        // Da nghi (khong con phan cong) nhung co don tai A01 trong ky: van phai co trong bang va tong.
        $daNghi = User::factory()->create();
        $this->don($daNghi, 50_000, '2026-12-11 03:00:00');

        $this->actingAs($quanLyA01);
        $bang = Livewire::test(DoanhSoNhanVien::class)->assertOk();
        $bang->assertCanSeeTableRecords([$thuNganA01, $daNghi])
            ->assertCanNotSeeTableRecords([$this->nguoi('ql.mienbac@example.com')])
            ->assertTableColumnStateSet('tien', 100_000, $thuNganA01)
            ->assertTableColumnStateSet('tien', 50_000, $daNghi);

        $doanhThuQuay = (int) BaoCaoBanHang::donHoanThanh(['ky' => 'thang-nay'])
            ->where('don_hang.kenh', 'tai_quay')->where('don_hang.don_vi_id', $this->unit('A01')->id)
            ->sum('tong_tien');
        $this->assertSame(150_000, $doanhThuQuay);
    }

    /** theoNguoiBan() khong duoc tu lay dong dau khi co nhieu nguoi: phai loc dung nguoi dang nhap. */
    public function test_trang_doanh_so_cua_toi_dung_khi_co_nguoi_ma_nho_hon_va_lon_hon(): void
    {
        $toi = $this->nguoi('thungan.a01@example.com')->workAt($this->unit('A01'));
        $chu = $this->nguoi('chu@example.com'); // id nho hon (tao truoc trong seeder)
        $sauToi = User::factory()->create(['id' => $toi->id + 1000]); // id lon hon

        $this->don($toi, 150_000, '2026-12-10 03:00:00');
        $this->don($chu, 999_000, '2026-12-10 03:00:00');
        $this->don($sauToi, 888_000, '2026-12-10 03:00:00');

        $this->actingAs($toi);
        Livewire::test(DoanhSoCuaToi::class)->assertOk()
            ->assertSee('150.000 ₫')->assertDontSee('999.000 ₫')->assertDontSee('888.000 ₫');
    }

    /** Chua ban gi trong ky thi thay 0, khong phai lay nham so cua nguoi khac. */
    public function test_trang_doanh_so_cua_toi_chua_co_don_thi_thay_0(): void
    {
        $toi = $this->nguoi('thungan.a01@example.com')->workAt($this->unit('A01'));
        $this->don($this->nguoi('chu@example.com'), 999_000, '2026-12-10 03:00:00');

        $this->actingAs($toi);
        Livewire::test(DoanhSoCuaToi::class)->assertOk()->assertSee('0 ₫')->assertDontSee('999.000 ₫');
    }

    public function test_quyen_truy_cap_can_co_phan_cong_dang_lam(): void
    {
        $this->actingAs(User::factory()->create());
        $this->assertFalse(DoanhSoCuaToi::canAccess());
    }
}
