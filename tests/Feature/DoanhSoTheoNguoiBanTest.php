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
            ->assertSee('150.000đ')->assertDontSee('999.000đ');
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

    public function test_quyen_truy_cap_can_co_phan_cong_dang_lam(): void
    {
        $this->actingAs(User::factory()->create());
        $this->assertFalse(DoanhSoCuaToi::canAccess());
    }
}
