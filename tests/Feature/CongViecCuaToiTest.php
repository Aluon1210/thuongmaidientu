<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Khoi "Cong viec cua toi" o /tai-khoan: chi nhan vien thay, so don chi tinh don minh ban da xong.
 */
class CongViecCuaToiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    private function nguoi(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function don(User $nguoiBan, string $trangThai, string $luc, int $tien): void
    {
        DB::table('don_hang')->insert([
            'kenh' => 'tai_quay', 'trang_thai' => $trangThai, 'don_vi_id' => OrgUnit::query()->where('code', 'A01')->value('id'),
            'nguoi_ban_id' => $nguoiBan->id, 'tien_hang' => $tien, 'tong_tien' => $tien,
            'hoan_thanh_luc' => $trangThai === 'hoan_thanh' ? $luc : null, 'created_at' => $luc, 'updated_at' => $luc,
        ]);
    }

    public function test_khach_khong_thay_khoi_cong_viec(): void
    {
        $this->actingAs(User::factory()->create())->get(route('tai-khoan'))
            ->assertOk()->assertDontSee('Công việc của tôi');
    }

    public function test_thu_ngan_thay_ca_dang_mo_va_don_cua_minh(): void
    {
        $this->travelTo('2026-12-24 03:00:00'); // 10:00 gio VN
        $thuNgan = $this->nguoi('thungan.a01@example.com');
        $khac = $this->nguoi('ql.a01@example.com');
        $a01 = OrgUnit::query()->where('code', 'A01')->value('id');

        $ca = DB::table('ca_lam')->insertGetId(['don_vi_id' => $a01, 'thu_ngan_id' => $thuNgan->id, 'tien_dau_ca' => 500000, 'mo_luc' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->don($thuNgan, 'hoan_thanh', '2026-12-24 02:00:00', 120000);   // hom nay
        $this->don($thuNgan, 'hoan_thanh', '2026-12-23 16:30:00', 80000);    // 23:30 ngay 23 gio VN: thang nay, khong phai hom nay
        $this->don($thuNgan, 'hoan_thanh', '2026-11-30 10:00:00', 999000);   // thang truoc
        $this->don($thuNgan, 'da_huy', '2026-12-24 02:00:00', 50000);       // don huy khong tinh
        $this->don($khac, 'hoan_thanh', '2026-12-24 02:00:00', 70000);       // nguoi khac ban
        $donDau = DB::table('don_hang')->min('id');
        DB::table('thanh_toan')->insert(['don_hang_id' => $donDau, 'ca_lam_id' => $ca, 'hinh_thuc' => 'tien_mat', 'so_tien' => 120000, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($thuNgan)->get(route('tai-khoan'))->assertOk()
            ->assertSeeInOrder(['Công việc của tôi', $thuNgan->ma_nhan_vien, 'Cửa hàng A01', 'Thu ngân', '(đang làm)'])
            ->assertSeeInOrder(['Ca đang mở ở', '10:00 24/12', '500.000 đ', '120.000 đ'])
            ->assertSeeInOrder(['Đơn bán hôm nay', '1', 'Tiền hôm nay', '120.000 đ', 'Tiền tháng này (2 đơn)', '200.000 đ'])
            ->assertSee(['Bán hàng', 'Ca làm', 'Tra cứu còn hàng'])
            ->assertDontSee('999.000 đ');
    }

    /** theoNguoiBan() khong duoc tu lay dong dau khi co nhieu nguoi: phai loc dung nguoi dang nhap. */
    public function test_cong_viec_cua_toi_dung_khi_co_nguoi_ma_nho_hon_va_lon_hon(): void
    {
        $this->travelTo('2026-12-24 03:00:00'); // 10:00 gio VN
        $thuNgan = $this->nguoi('thungan.a01@example.com');
        $chu = $this->nguoi('chu@example.com'); // id nho hon (tao truoc trong seeder)
        $sauThuNgan = User::factory()->create(['id' => $thuNgan->id + 1000]); // id lon hon

        $this->don($thuNgan, 'hoan_thanh', '2026-12-24 02:00:00', 120000);
        $this->don($chu, 'hoan_thanh', '2026-12-24 02:00:00', 999000);
        $this->don($sauThuNgan, 'hoan_thanh', '2026-12-24 02:00:00', 888000);

        $this->actingAs($thuNgan)->get(route('tai-khoan'))->assertOk()
            ->assertSeeInOrder(['Đơn bán hôm nay', '1', 'Tiền hôm nay', '120.000 đ'])
            ->assertDontSee('999.000 đ')->assertDontSee('888.000 đ');
    }

    /** Chua ban gi trong ngay thi thay 0, khong phai lay nham so cua nguoi khac. */
    public function test_cong_viec_cua_toi_chua_ban_gi_thi_thay_0(): void
    {
        $this->travelTo('2026-12-24 03:00:00');
        $thuNgan = $this->nguoi('thungan.a01@example.com');
        $this->don($this->nguoi('chu@example.com'), 'hoan_thanh', '2026-12-24 02:00:00', 999000);

        $this->actingAs($thuNgan)->get(route('tai-khoan'))->assertOk()
            ->assertSeeInOrder(['Đơn bán hôm nay', '0', 'Tiền hôm nay', '0 đ'])
            ->assertDontSee('999.000 đ');
    }

    public function test_thu_kho_khong_co_quyen_ban_thi_khong_thay_nut_ban_hang(): void
    {
        $this->actingAs($this->nguoi('thukho.a01@example.com'))->get(route('tai-khoan'))->assertOk()
            ->assertSee(['Công việc của tôi', 'Tra cứu còn hàng'])
            ->assertDontSee(['Bạn chưa mở ca', '/admin/ban-hang']);
    }
}
