<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Filament\Pages\TraCuuBaoHanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hoa don giay 80 mm (the QUAY-05 buoc 1 den 3).
 */
class InHoaDonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 110_000]);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => '10']);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $this->withSession([SetActiveOrgUnit::SESSION_KEY => $this->donVi('A02')]);
    }

    /** 2 op x 110.000, giam 10.000, tru 300 diem = 30.000; con 180.000: the 100.000, tien mat 80.000 (dua 100.000). */
    private function ban(): DonHang
    {
        $khach = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0912345678', 'ten' => 'Khách Quen', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $khach, 'so_diem' => 500, 'ly_do' => 'dieu_chinh', 'created_at' => now(), 'updated_at' => now()]);

        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 2],
            'tong_da_xem' => 180_000,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 100_000], ['hinh_thuc' => 'the_ngan_hang', 'so_tien' => 100_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'so_dien_thoai' => '0912345678',
            'giam_gia' => '10000',
            'ly_do_giam_gia' => 'Khách quen',
            'so_diem' => '300',
        ]);
    }

    public function test_so_lay_tu_don_da_luu_va_tien_dua_chi_hien_khi_in_ngay(): void
    {
        $don = $this->ban();
        $ten = (string) DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->value('ten_hang');
        DB::table('bien_the')->update(['gia_ban' => 999_000]);
        DB::table('san_pham')->update(['ten' => 'Tên mới', 'thue_suat' => '5']);

        // Thue: 180.000 - 180.000 / 1,1 = 16.364.
        $dong = [$don->donVi->name, $don->ma(), e($ten), '2 × 110.000 ₫', 'Tiền hàng', '220.000 ₫', '-10.000 ₫', '-30.000 ₫', 'Tổng cộng', '180.000 ₫',
            'Thuế GTGT 10%', '16.364 ₫', 'Tiền mặt', '80.000 ₫', 'Thẻ', '100.000 ₫', '<svg'];
        $this->get(route('hoa-don.in', ['ma' => $don->ma()]))->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeInOrder($dong, false)
            ->assertDontSee(['999.000', 'Tên mới', 'Khách đưa', 'Tiền thối', 'Đã hủy', '0912345678', 'Khách Quen']);

        $this->get(route('hoa-don.in', ['ma' => $don->ma(), 'dua' => 100_000]))->assertSeeInOrder(['Khách đưa', '100.000 ₫', 'Tiền thối', '20.000 ₫']);
        foreach (['79999', '-1', 'abc', ['1']] as $sai) {
            $this->get(route('hoa-don.in', ['ma' => $don->ma(), 'dua' => $sai]))->assertOk()->assertDontSee('Khách đưa');
        }
    }

    public function test_don_da_huy_in_lai_thi_ghi_ro_da_huy_va_khoan_hoan(): void
    {
        $don = $this->ban();
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don->id, 'Khách đổi ý');

        $this->get(route('hoa-don.in', ['ma' => $don->ma(), 'dua' => 100_000]))->assertOk()
            ->assertSeeInOrder(['Đã hủy', 'Hủy lúc', 'Hoàn Tiền mặt', '-80.000 ₫', 'Hoàn Thẻ', '-100.000 ₫'])->assertDontSee('Khách đưa');
    }

    public function test_doi_ma_don_sang_cua_hang_khac_hoac_thieu_quyen_thi_bi_tu_choi(): void
    {
        $diaChi = route('hoa-don.in', ['ma' => $this->ban()->ma()]);
        $khac = $this->don('B01', [[$this->op, 1]]);
        // Don truc tuyen va don chua xong khong co hoa don tai quay.
        $this->get(route('hoa-don.in', ['ma' => $khac->ma()]))->assertNotFound();
        DB::table('don_hang')->where('id', $khac->id)->update(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()]);
        $this->get(route('hoa-don.in', ['ma' => $khac->ma()]))->assertForbidden();
        $this->get('/admin/hoa-don/DH1')->assertNotFound();

        foreach ([['thungan.a01@example.com', 'A01'], ['thukho.a01@example.com', 'A01']] as [$email, $cuaHang]) {
            $this->flushSession();
            $this->actingAs($this->lamViec($email, $cuaHang));
            $this->get($diaChi)->assertForbidden();
        }

        $this->flushSession();
        auth()->logout();
        $this->get($diaChi)->assertRedirect();
    }

    public function test_in_lai_o_tra_cuu_chi_co_voi_don_trong_pham_vi(): void
    {
        $don = $this->ban();
        $khac = $this->don('B01', [[$this->op, 1]]);
        DB::table('don_hang')->where('id', $khac->id)->update(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()]);

        Livewire::test(TraCuuBaoHanh::class)->set('tuKhoa', '0912345678')->call('tim')
            ->assertSee([$don->ma(), $khac->ma(), 'In lại'])
            ->assertSee(route('hoa-don.in', ['ma' => $don->ma()]))
            ->assertDontSee(route('hoa-don.in', ['ma' => $khac->ma()]));
    }

    public function test_nut_in_o_don_vua_ban_mang_tien_khach_dua(): void
    {
        $this->blade("@include('filament.partials.in-hoa-don', ['ma' => 'DH000001', 'nhan' => 'In hóa đơn', 'dua' => 100000])")
            ->assertSee('In hóa đơn')->assertSee('admin/hoa-don/DH000001?dua=100000', false);
    }
}
