<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\ViewKhachHang;
use App\Modules\KhachHang\Models\KhachHang;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hang thanh vien (the KH-04). Moc mac dinh: Bac 5, Vang 20, Kim cuong 50 trieu trong 12 thang.
 */
class HangThanhVienTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private KhachHang $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->travelTo('2026-12-24 03:00:00');
        $this->khach = KhachHang::query()->create(['so_dien_thoai' => '0912345678', 'ten' => 'Khách Quen']);
    }

    public function test_dung_moc_thi_len_hang_thieu_mot_dong_thi_chua(): void
    {
        $don = $this->mua(4_999_999);
        $this->assertSame(['ten' => 'Thành viên', 'chiTieu' => 4_999_999, 'hangKe' => 'Bạc', 'conThieu' => 1], $this->khach->hang());

        DB::table('don_hang')->where('id', $don)->update(['tong_tien' => 5_000_000]);
        $this->assertSame('Hạng Bạc · còn 15.000.000 ₫ tới Vàng', $this->khach->dongHang());

        $this->mua(45_000_000);
        $this->assertSame('Hạng Kim cương · hạng cao nhất', $this->khach->dongHang());
    }

    public function test_don_qua_12_thang_va_don_chua_xong_khong_tinh(): void
    {
        $this->mua(25_000_000, '2025-12-23 03:00:00');
        $this->mua(25_000_000, null, 'cho_xac_nhan');
        $this->assertSame(0, $this->khach->hang()['chiTieu']);

        $this->mua(20_000_000, '2025-12-24 03:00:00');
        $this->assertSame('Vàng', $this->khach->hang()['ten']);
    }

    public function test_tra_hang_lam_tut_hang(): void
    {
        $goc = $this->mua(21_000_000);
        $this->assertSame('Vàng', $this->khach->hang()['ten']);

        $tra = $this->mua(-2_000_000);
        DB::table('don_hang')->where('id', $tra)->update(['don_goc_id' => $goc]);
        $this->assertSame(['ten' => 'Bạc', 'chiTieu' => 19_000_000, 'hangKe' => 'Vàng', 'conThieu' => 1_000_000], $this->khach->hang());
    }

    public function test_hien_hang_o_hop_thu_tien_va_ho_so_khach(): void
    {
        $this->mua(20_000_000);
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => '8930000000017']);
        $this->actingAs($thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($thuNgan, 0);

        Livewire::test(BanHang::class)->call('quet', '8930000000017')
            ->assertDontSee('Hạng Vàng')
            ->set('soDienThoai', '0912 345 678')
            ->assertSee('Hạng Vàng · còn 30.000.000 ₫ tới Kim cương')
            ->set('soDienThoai', '0987654321')
            ->assertDontSee('Hạng Vàng');

        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));
        Livewire::test(ViewKhachHang::class, ['record' => $this->khach->id])
            ->assertSee('Hạng Vàng · còn 30.000.000 ₫ tới Kim cương')
            ->assertSee('Mua 20.000.000 ₫ trong 12 tháng gần nhất.');
    }

    private function mua(int $tien, ?string $luc = '2026-12-20 03:00:00', string $trangThai = 'hoan_thanh'): int
    {
        $don = $this->don('A01', [[$this->may, 1]])->id;
        DB::table('don_hang')->where('id', $don)->update([
            'khach_hang_id' => $this->khach->id, 'trang_thai' => $trangThai, 'tong_tien' => $tien, 'hoan_thanh_luc' => $luc,
        ]);

        return $don;
    }
}
