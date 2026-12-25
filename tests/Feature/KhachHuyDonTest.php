<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Khach tu huy don chua xac nhan (the WEB-05).
 */
class KhachHuyDonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $khach;

    private DonHang $donCuaKhach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->khach = User::factory()->create();
        $this->donCuaKhach = $this->don('A02', [[$this->op, 2]]);
        DB::table('don_hang')->where('id', $this->donCuaKhach->id)->update(['nguoi_tao_id' => $this->khach->id]);
    }

    public function test_khach_huy_don_chua_xac_nhan_va_cua_hang_duoc_bao(): void
    {
        $this->trang($this->khach)->assertSee('Xác nhận hủy đơn')
            ->call('huy')
            ->assertSee('Đã hủy đơn')
            ->assertDontSee('Xác nhận hủy đơn');

        $don = $this->donCuaKhach->refresh();
        $this->assertSame(['da_huy', 'Khách tự hủy', $this->khach->id], [$don->trang_thai, $don->ly_do_huy, (int) $don->nguoi_huy_id]);
        $this->assertNotNull($don->huy_luc);
        $this->assertSame('that_bai', DB::table('thanh_toan')->where('don_hang_id', $don->id)->value('trang_thai'));
        $this->assertSame(5, $this->ton('A02', $this->op));
        $this->assertSame(0, DB::table('bien_dong_kho')->where(['loai_chung_tu' => 'don_hang', 'chung_tu_id' => $don->id])->count());
        $thongBao = DB::table('notifications')->sole();
        $this->assertSame($this->nhanVien('ql.a01@example.com')->id, (int) $thongBao->notifiable_id);
        $this->assertStringContainsString($don->ma(), (string) $thongBao->data);
    }

    public function test_ly_do_chon_duoc_ghi_lai_con_gia_tri_la_bi_bo(): void
    {
        $this->trang($this->khach)->set('lyDo', XuLyDonHang::LY_DO_KHACH[0])->call('huy');
        $this->assertSame('Khách tự hủy: '.XuLyDonHang::LY_DO_KHACH[0], $this->donCuaKhach->refresh()->ly_do_huy);

        DB::table('don_hang')->where('id', $this->donCuaKhach->id)->update(['trang_thai' => 'cho_xac_nhan']);
        $this->trang($this->khach)->set('lyDo', '<b>tự gõ</b>')->call('huy');
        $this->assertSame('Khách tự hủy', $this->donCuaKhach->refresh()->ly_do_huy);
    }

    public function test_khong_huy_duoc_don_cua_nguoi_khac(): void
    {
        $nguoiLa = User::factory()->create();

        $this->actingAs($nguoiLa)->get(route('don-hang.xem', $this->donCuaKhach->id))->assertNotFound();
        $this->assertKhongDuocHuy($nguoiLa);
    }

    public function test_trung_so_dien_thoai_thi_xem_duoc_nhung_khong_huy_duoc(): void
    {
        $trungSo = User::factory()->create();
        DB::table('khach_hang')->where('id', $this->donCuaKhach->khach_hang_id)->update(['tai_khoan_id' => $trungSo->id]);

        $this->trang($trungSo)->assertDontSee('Xác nhận hủy đơn');
        $this->assertKhongDuocHuy($trungSo);
    }

    public function test_cua_hang_da_xu_ly_thi_khach_khong_huy_duoc(): void
    {
        foreach (['dang_giao', 'hoan_thanh', 'giao_that_bai', 'da_huy'] as $trangThai) {
            DB::table('don_hang')->where('id', $this->donCuaKhach->id)->update(['trang_thai' => $trangThai]);

            $this->trang($this->khach)->assertDontSee('Xác nhận hủy đơn')->call('huy')->assertSee('không hủy được nữa');
            $this->assertSame($trangThai, $this->donCuaKhach->refresh()->trang_thai);
        }
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_trang_mo_tu_truoc_bam_sau_khi_cua_hang_xac_nhan_thi_bi_tu_choi(): void
    {
        $trang = $this->trang($this->khach);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        app(XuLyDonHang::class)->xacNhan($this->donCuaKhach, $nguoi, $nguoi->id);

        $trang->call('huy')->assertSee('không hủy được nữa')->assertSee('Đang giao');
        $this->assertSame(3, $this->ton('A02', $this->op));
    }

    public function test_khach_huy_truoc_thi_cua_hang_khong_xac_nhan_duoc(): void
    {
        app(XuLyDonHang::class)->khachHuy($this->donCuaKhach, $this->khach);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');

        try {
            app(XuLyDonHang::class)->xacNhan($this->donCuaKhach, $nguoi, $nguoi->id);
            $this->fail('Đơn đã hủy mà vẫn xác nhận được.');
        } catch (ValidationException $loi) {
            $this->assertStringContainsString('Đơn đã được xử lý', $loi->getMessage());
        }
        $this->assertSame(5, $this->ton('A02', $this->op));
    }

    public function test_cong_tac_nhan_don_tat_van_huy_duoc_don_cu(): void
    {
        app(BusinessSettings::class)->fill(['nhan_don_truc_tuyen' => false])->save();

        $this->trang($this->khach)->call('huy');

        $this->assertSame('da_huy', $this->donCuaKhach->refresh()->trang_thai);
    }

    private function trang(User $nguoi): Testable
    {
        return Livewire::actingAs($nguoi)->test('pages::chi-tiet-don', ['don' => $this->donCuaKhach->id]);
    }

    private function assertKhongDuocHuy(User $nguoi): void
    {
        try {
            app(XuLyDonHang::class)->khachHuy($this->donCuaKhach, $nguoi);
            $this->fail('Người không đặt đơn mà vẫn hủy được.');
        } catch (AuthorizationException) {
            $this->assertSame('cho_xac_nhan', $this->donCuaKhach->refresh()->trang_thai);
        }
    }
}
