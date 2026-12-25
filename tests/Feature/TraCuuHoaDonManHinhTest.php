<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Filament\Pages\TraCuuBaoHanh;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh tra cuu hoa don (the QUAY-11). Cach tim da co o TraCuuHoaDonTest; day kiem man hinh.
 */
class TraCuuHoaDonManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->travelTo('2026-12-24 03:00:00');
    }

    public function test_thieu_quyen_mo_thang_dia_chi_bi_tu_choi(): void
    {
        $this->actingAs($this->lamViec('thukho.a01@example.com', 'A01'));
        $this->get('/admin/tra-cuu-hoa-don')->assertForbidden();

        // Doi nguoi trong cung phien thi phien cu bi dang xuat (authenticateSessions).
        $this->flushSession();
        $this->actingAs($this->lamViec('thungan.a01@example.com', 'A01'));
        $this->get('/admin/tra-cuu-hoa-don')->assertOk()->assertSee('Số điện thoại, mã hóa đơn hoặc số sê-ri');
        $this->assertDatabaseMissing('permissions', ['name' => 'View:TraCuuBaoHanh']);
    }

    public function test_hien_ba_trang_thai_bao_hanh_va_khong_lo_gia_hay_khach(): void
    {
        $don = $this->ban([[$this->may, 1], [$this->op, 3]]);
        DB::table('chi_tiet_don_hang')->where(['don_hang_id' => $don, 'bien_the_id' => $this->may])->update(['so_seri' => 'IMEI-1', 'bao_hanh_den' => '2027-12-20']);
        DB::table('khach_hang')->update(['ten' => 'Khách Bí Mật']);
        $this->actingAs($this->lamViec('thungan.a01@example.com', 'A01'));
        $ma = 'DH'.str_pad((string) $don, 6, '0', STR_PAD_LEFT);

        $trang = Livewire::test(TraCuuBaoHanh::class)
            ->assertDontSee($ma)
            ->set('tuKhoa', $ma)->call('tim')
            ->assertSee([$ma, 'Cửa hàng B01', 'Mua lúc 20/12/2026 10:00', 'IMEI-1', 'Còn bảo hành đến 20/12/2027', 'Không bảo hành', 'Tìm thấy 1 hóa đơn.'])
            ->assertDontSee(['100.000', '100000', 'Khách Bí Mật', '0912345678', 'Phố Huế']);

        $duLieu = (string) json_encode($trang->get('don'));
        foreach (['100000', 'gia_von', 'don_gia', 'Phố Huế', '0912345678'] as $cam) {
            $this->assertStringNotContainsString($cam, $duLieu);
        }

        DB::table('chi_tiet_don_hang')->where('don_hang_id', $don)->update(['bao_hanh_den' => '2026-12-23']);
        $trang->call('tim')->assertSee('Hết hạn ngày 23/12/2026')->assertDontSee('Còn bảo hành');
    }

    public function test_o_trong_go_thieu_va_don_chua_xong_chi_hien_loi_nhac(): void
    {
        $don = $this->ban([[$this->may, 1]]);
        DB::table('don_hang')->where('id', $don)->update(['trang_thai' => 'dang_giao']);
        $this->actingAs($this->lamViec('thungan.a01@example.com', 'A01'));
        $trang = Livewire::test(TraCuuBaoHanh::class);

        $trang->call('tim')->assertSee('Nhập đủ số điện thoại')->assertSet('don', []);
        foreach (['091234567', 'DH'.str_pad((string) $don, 6, '0', STR_PAD_LEFT)] as $tu) {
            $trang->set('tuKhoa', $tu)->call('tim')->assertSee('Không tìm thấy hóa đơn.')->assertSet('don', []);
        }
    }

    /** @param  list<array{int, int}>  $dong */
    private function ban(array $dong): int
    {
        $don = $this->don('B01', $dong)->id;
        DB::table('don_hang')->where('id', $don)->update(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => '2026-12-20 03:00:00']);

        return $don;
    }
}
