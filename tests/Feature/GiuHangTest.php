<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ViewDonHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Support\TraCuuConHang;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Don truc tuyen cho xac nhan giu hang (the KHO-19). Moi mon ton 5 o A02; A01 them 5 cai op.
 */
class GiuHangTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->chuanBiHang();
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
    }

    public function test_quay_khong_ban_hang_dang_giu_va_bao_ly_do_huy_don_thi_ban_duoc(): void
    {
        $this->ton2();
        $don = $this->don('A02', [[$this->op, 2]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $ma = (string) DB::table('bien_the')->where('id', $this->op)->value('ma_hang');

        $kq = HangTaiQuay::quet($nguoi, $ma);
        $this->assertNull($kq['hang']);
        $this->assertStringContainsString('2 đang giữ cho đơn trực tuyến', (string) $kq['loi']);
        $this->assertFalse(HangTaiQuay::gio($nguoi, [$this->op => 1])['hop_le']);

        app(XuLyDonHang::class)->huy($don, $nguoi, 'Khách đổi ý');

        $this->assertSame(2, HangTaiQuay::quet($nguoi, $ma)['hang']['so_con'] ?? null);
        $this->assertTrue(HangTaiQuay::gio($nguoi, [$this->op => 2])['hop_le']);
        $this->assertSame(2, $this->ton('A02', $this->op));
    }

    public function test_giu_mot_phan_thi_bao_so_con_lai_va_so_dang_giu(): void
    {
        $this->ton2();
        $this->don('A02', [[$this->op, 1]]);
        // Don cua hang khac khong tinh.
        $this->don('B01', [[$this->op, 2]]);

        $dong = HangTaiQuay::gio($this->lamViec('ql.a01@example.com', 'A02'), [$this->op => 2])['dong'][0];

        $this->assertSame(1, $dong['so_con']);
        $this->assertStringContainsString('chỉ còn 1, 1 đang giữ cho đơn trực tuyến', (string) $dong['loi']);
    }

    public function test_dat_hang_khong_xep_vao_cua_hang_da_giu_het(): void
    {
        $this->assertSame($this->donVi('A02'), $this->datHang());

        $this->don('A02', [[$this->op, 4]]);
        $this->assertSame($this->donVi('A01'), $this->datHang());

        $this->don('A01', [[$this->op, 4]]);
        $this->assertThrows(fn () => $this->datHang(), ValidationException::class);
    }

    public function test_chuyen_don_khong_sang_cua_hang_da_giu_het(): void
    {
        $don = $this->don('A02', [[$this->op, 2]]);
        $this->don('A01', [[$this->op, 4]]);
        $chu = $this->lamViec('chu@example.com', 'DN');

        $this->assertNotContains($this->donVi('A01'), array_column(app(XuLyDonHang::class)->cuaHangNhanDuoc($don, $chu), 'id'));
        $this->assertThrows(fn () => app(XuLyDonHang::class)->chuyen($don, $chu, $this->donVi('A01')), ValidationException::class);
    }

    public function test_xac_nhan_tru_ton_dung_mot_lan_va_khong_tu_chan_minh(): void
    {
        $this->ton2();
        $don = $this->don('A02', [[$this->op, 2]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');

        app(XuLyDonHang::class)->xacNhan($don, $nguoi, $nguoi->id);

        $this->assertSame(0, $this->ton('A02', $this->op));
        $this->assertSame(1, DB::table('bien_dong_kho')->where(['loai_chung_tu' => 'don_hang', 'chung_tu_id' => $don->id])->count());
        $this->assertStringContainsString('đã hết hàng', (string) HangTaiQuay::gio($nguoi, [$this->op => 1])['dong'][0]['loi']);
    }

    public function test_web_va_tra_cuu_coi_hang_da_giu_het_la_het(): void
    {
        $sp = (int) DB::table('bien_the')->where('id', $this->op)->value('san_pham_id');
        DB::table('ton_kho')->where('bien_the_id', '!=', $this->op)->delete();
        $noiCon = fn (): array => DanhMucWeb::sanPham([$sp], DanhMucWeb::khung()['cuaHang'])[0]['kho'];
        $this->assertContains($this->donVi('A02'), $noiCon());

        $this->don('A02', [[$this->op, 5]]);

        $this->assertNotContains($this->donVi('A02'), $noiCon());
        $this->assertContains($this->donVi('A01'), $noiCon());
        $ten = array_column(TraCuuConHang::noiCon($this->lamViec('ql.a01@example.com', 'A02'), $this->op)['cua_hang'], 'ten');
        $this->assertNotContains(OrgUnit::query()->find($this->donVi('A02'))?->name, $ten);
    }

    public function test_man_don_hien_so_dang_giu_cho_don_khac(): void
    {
        $don = $this->don('A02', [[$this->op, 2]]);
        $this->don('A02', [[$this->op, 3]]);
        $this->actingAs($this->lamViec('ql.a01@example.com', 'A02'));

        Livewire::test(ViewDonHang::class, ['record' => $don->id])->assertSee('5 (3 đang giữ cho đơn khác)');
    }

    private function ton2(): void
    {
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->update(['so_luong' => 2]);
    }

    /** Khach o sat A02 dat 2 cai op; tra ve cua hang duoc xep. */
    private function datHang(): int
    {
        $khach = User::factory()->create();
        $cua = OrgUnit::query()->findOrFail($this->donVi('A02'));
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        $don = app(DatHang::class)->handle($khach, [$this->op => 2], (float) $cua->latitude, (float) $cua->longitude,
            ['ten' => 'Khách', 'so_dien_thoai' => '09'.random_int(10_000_000, 99_999_999), 'dia_chi' => '1 Phố Huế'], 2 * $gia);
        // Don vua dat khong tinh vao cac buoc sau.
        DB::table('don_hang')->where('id', $don)->update(['trang_thai' => 'da_huy']);

        return (int) DB::table('don_hang')->where('id', $don)->value('don_vi_id');
    }
}
