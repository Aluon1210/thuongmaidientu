<?php

namespace Tests\Feature;

use App\Actions\GhiKho;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Filament\Resources\SoKho\Pages\ListSoKho;
use App\Filament\Resources\SoKho\SoKhoResource;
use App\Filament\Resources\SoKho\Widgets\TonLechSoKho;
use App\Models\BienDongKho;
use App\Models\NhaCungCap;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Support\DoiSoatKho;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh so kho: pham vi, bo loc, mo chung tu goc, canh bao lech.
 */
class SoKhoManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        DB::table('bien_dong_kho')->delete();
        DB::table('ton_kho')->delete();
    }

    public function test_loc_theo_noi_san_pham_va_ngay_viet_nam(): void
    {
        [$mot, $hai] = $this->haiSanPham();
        // 00:30 ngay 06/01 gio Viet Nam la 17:30 ngay 05/01 UTC.
        $som = $this->dong('A01', $mot, '2026-01-05 17:30:00');
        $khuya = $this->dong('A01', $hai, '2026-01-05 16:30:00');
        $khac = $this->dong('B01', $mot, '2026-01-05 17:30:00');
        $this->vao('chu@example.com', 'DN');

        Livewire::test(ListSoKho::class)->assertCanSeeTableRecords([$som, $khuya, $khac], inOrder: false)
            ->filterTable('don_vi_id', $this->donVi('A01'))->assertCanSeeTableRecords([$som, $khuya])->assertCanNotSeeTableRecords([$khac])
            ->filterTable('san_pham', $this->sanPhamCua($mot))->assertCanSeeTableRecords([$som])->assertCanNotSeeTableRecords([$khuya, $khac])
            ->removeTableFilters()
            ->filterTable('ngay', ['tu' => '2026-01-06', 'den' => '2026-01-06'])
            ->assertCanSeeTableRecords([$som, $khac])->assertCanNotSeeTableRecords([$khuya])
            ->filterTable('ngay', ['tu' => null, 'den' => '2026-01-05'])
            ->assertCanSeeTableRecords([$khuya])->assertCanNotSeeTableRecords([$som, $khac])
            ->filterTable('ngay', ['tu' => 'abc', 'den' => null])->assertCountTableRecords(3);
    }

    public function test_chi_thay_pham_vi_cua_minh_va_can_quyen(): void
    {
        [$mot] = $this->haiSanPham();
        $a = $this->dong('A01', $mot, '2026-01-05 03:00:00');
        $b = $this->dong('B01', $mot, '2026-01-05 03:00:00');

        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(ListSoKho::class)->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);

        $this->vao('thungan.a01@example.com', 'A01');
        $this->assertFalse(SoKhoResource::canViewAny());
        $this->get(SoKhoResource::getUrl())->assertForbidden();
    }

    public function test_mo_duoc_chung_tu_goc_khi_co_man_hinh_va_quyen(): void
    {
        [$mot, $hai] = $this->haiSanPham();
        $don = $this->don('A01', [[$mot, 1]]);
        $phieu = DB::table('phieu_nhap_hang')->insertGetId([
            'don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => NhaCungCap::create(['ten' => 'Nhà cung cấp'])->id,
            'trang_thai' => 'hoan_thanh', 'tong_tien' => 100, 'tien_thue' => 0,
            'nguoi_tao_id' => $this->nhanVien('chu@example.com')->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $cuaDon = $this->dong('A01', $mot, '2026-01-05 03:00:00', 'don_hang', $don->id);
        $cuaPhieu = $this->dong('A01', $hai, '2026-01-05 03:00:00', 'phieu_nhap_hang', $phieu);
        $kiemKe = $this->dong('A01', $hai, '2026-01-05 03:00:00', 'phieu_kiem_ke', $phieu);

        $duongDon = 'href="'.DonHangResource::getUrl('view', ['record' => $don]).'"';
        $duongPhieu = 'href="'.PhieuNhapHangResource::getUrl('view', ['record' => $phieu]).'"';

        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(ListSoKho::class)
            ->assertSeeHtml($duongDon)->assertSeeHtml($duongPhieu)
            ->assertTableColumnStateSet('chung_tu', 'Đơn '.TienIch::ma($don->id), $cuaDon)
            ->assertTableColumnStateSet('chung_tu', 'Phiếu kiểm kê #'.$phieu, $kiemKe);
        // Dong kiem ke trung so chung tu khong duoc dan toi phieu nhap.
        $this->assertSame(1, substr_count(Livewire::test(ListSoKho::class)->html(), $duongPhieu));
        $this->get(PhieuNhapHangResource::getUrl('view', ['record' => $phieu]))->assertOk();

        // Xem so kho duoc nhung khong duoc xem phieu nhap thi chi thay chu.
        Role::findByName('Quản lý', 'web')->revokePermissionTo('View:PhieuNhapHang');
        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(ListSoKho::class)->assertDontSeeHtml($duongPhieu)->assertSeeHtml($duongDon);
    }

    public function test_canh_bao_chi_hien_khi_ton_lech_trong_pham_vi(): void
    {
        [$mot] = $this->haiSanPham();
        $this->dong('A01', $mot, '2026-01-05 03:00:00');
        $this->dong('B01', $mot, '2026-01-05 03:00:00');
        $canhBao = 'Cảnh báo: tồn lệch với sổ kho';

        $this->vao('chu@example.com', 'DN');
        $this->get(SoKhoResource::getUrl())->assertOk()->assertDontSee($canhBao);

        DB::table('ton_kho')->where('don_vi_id', $this->donVi('B01'))->update(['so_luong' => 7]);
        $lech = DoiSoatKho::lech($this->vao('chu@example.com', 'DN'))->get();
        Livewire::test(ListSoKho::class)->assertSet('coLech', true)->assertSeeLivewire(TonLechSoKho::class);
        Livewire::test(TonLechSoKho::class)->assertCanSeeTableRecords($lech)
            ->assertSeeInOrder([$canhBao, 'B01', '+6']);

        // Quan ly A01 khong thay lech cua B01.
        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(ListSoKho::class)->assertSet('coLech', false)->assertDontSeeLivewire(TonLechSoKho::class);
    }

    /** @return array{int, int} hai bien the cua hai san pham khac nhau */
    private function haiSanPham(): array
    {
        $ds = DB::table('bien_the')->orderBy('id')->get(['id', 'san_pham_id'])->unique('san_pham_id')->values();

        return [(int) $ds[0]->id, (int) $ds[1]->id];
    }

    private function sanPhamCua(int $bienThe): int
    {
        return (int) DB::table('bien_the')->where('id', $bienThe)->value('san_pham_id');
    }

    /** Ghi mot dong qua GhiKho (ton va so khop nhau) roi dat lai thoi diem ghi (UTC). */
    private function dong(string $ma, int $bienThe, string $luc, string $loai = 'phieu_nhap_hang', int $chungTu = 1): BienDongKho
    {
        DB::transaction(fn () => app(GhiKho::class)->ghi(
            $this->donVi($ma), [$bienThe => ['so_luong' => 1, 'gia_von' => 100]], $loai, $chungTu, $this->nhanVien('chu@example.com'),
        ));
        $dong = BienDongKho::query()->latest('id')->firstOrFail();
        DB::table('bien_dong_kho')->where('id', $dong->id)->update(['created_at' => $luc]);

        return $dong;
    }

    private function vao(string $email, string $ma): User
    {
        $user = $this->lamViec($email, $ma);
        $this->actingAs($user);

        return $user;
    }
}
