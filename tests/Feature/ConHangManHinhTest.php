<?php

namespace Tests\Feature;

use App\Filament\Pages\ConHang;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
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
 * Trang "Con hang o dau". Cach tinh da co o TraCuuConHangTest; day kiem man hinh.
 */
class ConHangManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->may)->update(['ma_vach' => '8930000000017']);
        DB::table('ton_kho')->where('don_vi_id', $this->donVi('B01'))->update(['gia_von_binh_quan' => 123456]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function nguoi(string $email, string $ma): void
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->flushSession();
        $this->actingAs($nguoi);
    }

    public function test_moi_vai_tro_mo_duoc_va_shield_khong_sinh_quyen_trang(): void
    {
        foreach (['thungan.a01@example.com|A01', 'thukho.a01@example.com|A01', 'ql.a01@example.com|A01', 'ketoan@example.com|DN', 'chu@example.com|DN'] as $ai) {
            $this->nguoi(...explode('|', $ai));
            $this->get(ConHang::getUrl())->assertOk()->assertSee('Quét mã hoặc gõ tên');
        }

        $this->assertArrayNotHasKey(ConHang::class, FilamentShield::getPages() ?? []);
    }

    public function test_quet_ma_hien_cua_hang_moi_chuoi_khong_lo_gia_von(): void
    {
        $this->nguoi('thungan.a01@example.com', 'A01');
        $ten = fn (string $ma): string => DB::table('org_units')->where('code', $ma)->value('name');

        DB::table('org_units')->where('code', 'B01')->update(['address' => '2 Phố Thử', 'phone' => '0900000000']);

        Livewire::test(ConHang::class)
            ->set('tuKhoa', '8930000000017')->call('tim')
            ->assertSee([$ten('A02'), $ten('B01'), 'Còn 5'])
            ->assertSee('2 Phố Thử')->assertSeeHtml('href="tel:0900000000"')
            ->assertDontSee(['123456', '123.456']);
    }

    public function test_nhieu_ket_qua_thi_chon_va_ba_cau_tra_loi_khi_khong_co(): void
    {
        $this->nguoi('thungan.a01@example.com', 'A01');
        $hang = DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')->where('bien_the.id', $this->may)->first(['san_pham.id', 'san_pham.ten', 'bien_the.ma_hang']);
        $this->datGia(DB::table('bien_the')->insertGetId(['san_pham_id' => $hang->id, 'ma_hang' => 'THEM-01']), 1);

        $trang = Livewire::test(ConHang::class)
            ->set('tuKhoa', $hang->ten)->call('tim')
            ->assertSee('Chọn mặt hàng')
            ->assertDontSee('Còn 5')
            ->call('xem', $this->may)->assertSee('Còn 5');

        $trang->set('tuKhoa', 'THEM-01')->call('tim')->assertSee('Không cửa hàng nào còn mặt hàng này.');
        $trang->set('tuKhoa', 'khong-co-ma-nay')->call('tim')->assertSee('Không có mặt hàng nào khớp');
        $trang->set('tuKhoa', '  ')->call('tim')->assertSee('mã hoặc tên');

        DB::table('bien_the')->where('id', $this->may)->update(['dang_hoat_dong' => false]);
        $trang->set('tuKhoa', $hang->ma_hang)->call('tim')->assertSee('đã ngừng bán')->assertDontSee('Còn 5');
    }
}
