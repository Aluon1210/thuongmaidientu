<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ListDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ViewDonHang;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\EditOrgUnit;
use App\Modules\Nen\Filament\Resources\Users\Pages\EditUser;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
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
            ->searchTable(TienIch::ma($choA02->id))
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

    public function test_tim_don_theo_so_dien_thoai_viet_cach_nao_cung_ra(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $khac = $this->don('A02', [[$this->op, 1]]);
        DB::table('don_hang')->where('id', $khac->id)->update(['so_dien_thoai_nhan' => '0987654321']);
        $this->dangNhap('ql.a01@example.com', 'A02');

        foreach (['0912345678', '0912 345 678', '0912.345.678', '+84912345678', '+84 912 345 678', '345 678'] as $tim) {
            Livewire::test(ListDonHang::class)
                ->searchTable($tim)
                ->assertCanSeeTableRecords([$don])
                ->assertCanNotSeeTableRecords([$khac]);
        }
    }

    public function test_chi_tiet_don_doc_them_toi_da_mot_cau_moi_mon(): void
    {
        $this->dangNhap('ql.a01@example.com', 'A02');
        $dem = function (int $soMon): int {
            $don = $this->don('A02', array_fill(0, $soMon, [$this->op, 1]));
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(ViewDonHang::class, ['record' => $don->id])->assertSee('Còn tại cửa hàng');

            return count(DB::getQueryLog());
        };

        $this->assertLessThanOrEqual($dem(2) + 10, $dem(12));
    }

    public function test_xoa_nhan_vien_hoac_cua_hang_da_co_chung_tu_thi_bao_ly_do_va_giu_nguyen(): void
    {
        $nhanVien = $this->nhanVien('ql.a01@example.com');
        $this->don('A02', [[$this->op, 1]])->forceFill(['nguoi_giao_id' => $nhanVien->id])->save();
        $soPhanCong = $nhanVien->assignments()->count();
        $cuaHang = OrgUnit::query()->where('code', 'B01')->firstOrFail();
        $this->dangNhap('chu@example.com', 'DN');

        Livewire::test(EditUser::class, ['record' => $nhanVien->id])
            ->callAction(DeleteAction::class)
            ->assertNotified('Không xóa được: nhân viên đã có đơn hàng hoặc chứng từ. Hãy tắt "Đang làm việc".');
        $this->assertModelExists($nhanVien);
        $this->assertSame([2, 2], [$soPhanCong, $nhanVien->assignments()->count()]);

        Livewire::test(EditOrgUnit::class, ['record' => $cuaHang->id])
            ->callAction(DeleteAction::class)
            ->assertNotified('Không xóa được: đơn vị đã có tồn kho hoặc chứng từ. Hãy tắt "Đang hoạt động".');
        $this->assertModelExists($cuaHang);
    }

    private function dangNhap(string $email, string $ma): User
    {
        $this->actingAs($this->nhanVien($email))->withSession(['active_org_unit_id' => $this->donVi($ma)]);

        return $this->lamViec($email, $ma);
    }
}
