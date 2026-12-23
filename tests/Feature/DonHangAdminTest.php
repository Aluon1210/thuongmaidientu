<?php

namespace Tests\Feature;

use App\Filament\Resources\DonHang\DonHangResource;
use App\Filament\Resources\DonHang\Pages\ListDonHang;
use App\Filament\Resources\DonHang\Pages\ViewDonHang;
use App\Models\User;
use App\Support\DonCuaKhach;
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
 * Man hinh don truc tuyen trong trang quan tri (thay doi OpenSpec man-hinh-don-truc-tuyen).
 */
class DonHangAdminTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->chuanBiHang();
    }

    public function test_danh_sach_chi_co_don_trong_pham_vi_va_loc_theo_the(): void
    {
        $choA02 = $this->don('A02', [[$this->op, 1]]);
        $choB01 = $this->don('B01', [[$this->op, 1]]);
        $huy = $this->don('A02', [[$this->op, 1]]);
        DB::table('don_hang')->where('id', $huy->id)->update(['trang_thai' => 'da_huy']);
        $this->dangNhap('ql.a01@example.com', 'A02');

        Livewire::test(ListDonHang::class)
            ->assertCanSeeTableRecords([$choA02])
            ->assertCanNotSeeTableRecords([$choB01, $huy])
            ->set('activeTab', 'xong')
            ->assertCanSeeTableRecords([$huy])
            ->set('activeTab', 'tat_ca')
            ->searchTable(DonCuaKhach::ma($choA02->id))
            ->assertCanSeeTableRecords([$choA02])
            ->assertCanNotSeeTableRecords([$huy]);
        $this->assertSame('1', DonHangResource::getNavigationBadge());

        // Trang that, qua ca lop chon don vi dang lam.
        $this->get('/admin/don-hang')->assertOk()->assertSee('Đơn trực tuyến');
        $this->get('/admin/don-hang/'.$choA02->id)->assertOk()->assertSee($choA02->ma())->assertSee('Còn tại cửa hàng');
        $this->get('/admin/don-hang/'.$choB01->id)->assertNotFound();
    }

    public function test_quan_ly_tinh_thay_don_cua_cac_cua_hang_trong_tinh(): void
    {
        $choA02 = $this->don('A02', [[$this->op, 1]]);
        $choB01 = $this->don('B01', [[$this->op, 1]]);
        $this->dangNhap('ql.hanoi@example.com', 'T-HN');

        Livewire::test(ListDonHang::class)->assertCanSeeTableRecords([$choA02])->assertCanNotSeeTableRecords([$choB01]);
    }

    public function test_nhan_vien_khong_co_quyen_khong_vao_duoc_va_ke_toan_chi_xem(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);

        $this->dangNhap('thukho.a01@example.com', 'A01');
        $this->get('/admin/don-hang')->assertForbidden();

        $this->dangNhap('ketoan@example.com', 'DN');
        Livewire::test(ViewDonHang::class, ['record' => $don->id])
            ->assertActionHidden('xacNhan')
            ->assertActionHidden('huy');
    }

    public function test_xac_nhan_roi_giao_xong_tren_man_hinh(): void
    {
        $don = $this->don('A02', [[$this->may, 1]]);
        $nguoi = $this->dangNhap('ql.a01@example.com', 'A02');
        $dong = (int) $don->chiTiet->first()?->id;

        $trang = Livewire::test(ViewDonHang::class, ['record' => $don->id])
            ->assertActionVisible('xacNhan')
            ->assertActionHidden('hoanThanh')
            ->callAction('xacNhan', ['nguoi_giao_id' => null])
            ->assertHasActionErrors(['nguoi_giao_id' => 'required']);
        $this->assertSame('cho_xac_nhan', $don->refresh()->trang_thai);

        $trang->unmountAction()
            ->callAction('xacNhan', ['nguoi_giao_id' => $nguoi->id, 'seri' => [$dong => 'SN-9']])
            ->assertHasNoActionErrors()
            ->assertNotified('Đã chuyển sang đang giao.')
            ->assertActionHidden('huy')
            ->assertActionVisible('giaoThatBai')
            ->callAction('hoanThanh')
            ->assertNotified('Đơn đã hoàn thành.')
            ->assertActionHidden('giaoThatBai');

        $don->refresh();
        $this->assertSame('hoan_thanh', $don->trang_thai);
        $this->assertSame('SN-9', $don->chiTiet->first()?->so_seri);
    }

    public function test_nguoi_bam_sau_duoc_bao_don_da_xu_ly(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $this->dangNhap('ql.a01@example.com', 'A02');
        $trang = Livewire::test(ViewDonHang::class, ['record' => $don->id]);

        DB::table('don_hang')->where('id', $don->id)->update(['trang_thai' => 'da_huy']);

        $trang->callAction('huy', ['ly_do' => 'trễ'])
            ->assertNotified('Đơn đã được xử lý. Xem lại trạng thái mới của đơn.')
            ->assertActionHidden('xacNhan');
    }

    private function dangNhap(string $email, string $ma): User
    {
        $this->actingAs($this->nhanVien($email))->withSession(['active_org_unit_id' => $this->donVi($ma)]);

        return $this->lamViec($email, $ma);
    }
}
