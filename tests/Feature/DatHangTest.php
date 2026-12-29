<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\DonTrucTuyen\Support\TinhPhuong;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\TienIch;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class DatHangTest extends TestCase
{
    use RefreshDatabase;

    private int $bienThe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->bienThe = $this->bienTheCua('iphone-17-256gb');
        DB::table('ton_kho')->delete();
        $this->ton('A02', $this->bienThe, 5);
    }

    public function test_them_vao_gio_hoi_bien_the_khi_co_nhieu_va_chan_qua_gioi_han(): void
    {
        $trang = Livewire::test('pages::cua-hang')
            ->call('themVaoGio', 'iphone-17-256gb')
            ->assertSee('Chọn phiên bản')
            ->call('themBienThe', $this->bienThe)
            ->assertSee('Đã thêm');
        $this->assertSame([$this->bienThe => 1], GioHang::lay());

        for ($i = 0; $i < 12; $i++) {
            $trang->call('themBienThe', $this->bienThe);
        }
        $this->assertSame(GioHang::TOI_DA_MOI_MON, GioHang::tongSoLuong());
    }

    public function test_them_loi_noi_dung_mot_ly_do(): void
    {
        $trang = Livewire::test('pages::cua-hang');

        session(['gio_hang' => [$this->bienThe => GioHang::TOI_DA_MOI_MON]]);
        $trang->call('themBienThe', $this->bienThe)->assertSet('thongBao', 'Mỗi món tối đa 10 chiếc');

        session(['gio_hang' => array_fill(900000, GioHang::TOI_DA_DONG, 1)]);
        $trang->call('themBienThe', $this->bienThe)->assertSet('thongBao', 'Giỏ tối đa 20 món');

        session()->forget('gio_hang');
        DB::table('bien_the')->where('id', $this->bienThe)->update(['dang_hoat_dong' => false]);
        $trang->call('themBienThe', $this->bienThe)->assertSet('thongBao', 'Món này vừa ngừng bán');
        $this->assertSame([], GioHang::lay());
    }

    public function test_ten_phien_ban_khong_lap_gia_tri_da_co_trong_ten(): void
    {
        $ten = fn (string $sp, ?string $a, ?string $b = null) => TienIch::tenBienThe((object) ['ten' => $sp, 'thuoc_tinh_1' => $a, 'thuoc_tinh_2' => $b]);

        $this->assertSame('iPhone 17 256GB - Tím', $ten('iPhone 17 256GB', '256GB', 'Tím'));
        $this->assertSame('iPhone 17 256GB - 512GB / Tím', $ten('iPhone 17 256GB', '512GB', 'Tím'));
        $this->assertSame('Galaxy 12GB/256GB', $ten('Galaxy 12GB/256GB', '256gb'));
        $this->assertSame('Máy 256GB - 6GB', $ten('Máy 256GB', '6GB'));
        $this->assertSame('Cáp 1.5m - 5m', $ten('Cáp 1.5m', '5m'));
        $this->assertSame('Ốp lưng', $ten('Ốp lưng', null));
    }

    public function test_khong_them_bien_the_ngung_ban_va_bo_khoi_gio(): void
    {
        $this->assertNull(GioHang::them($this->bienThe));
        DB::table('bien_the')->where('id', $this->bienThe)->update(['dang_hoat_dong' => false]);

        $this->assertSame('Món này vừa ngừng bán', GioHang::them($this->bienThe));
        $this->get(route('gio-hang'))->assertOk()->assertSee('không còn bán')->assertSee('Giỏ hàng đang trống');
        $this->assertSame([], GioHang::lay());
    }

    public function test_gio_con_nguyen_sau_khi_dang_nhap(): void
    {
        $khach = User::factory()->create();
        GioHang::them($this->bienThe);

        $this->withSession(['gio_hang' => GioHang::lay(), 'url.intended' => route('gio-hang')])
            ->post(route('login.store'), ['email' => $khach->email, 'password' => 'password'])
            ->assertRedirect(route('gio-hang'))
            ->assertSessionHas('gio_hang', [$this->bienThe => 1]);
    }

    public function test_khach_chua_dang_nhap_hoac_chua_xac_nhan_email_khong_dat_duoc(): void
    {
        GioHang::them($this->bienThe);
        Livewire::test('pages::gio-hang')->call('datHang')->assertRedirect(route('login'));

        Livewire::actingAs(User::factory()->unverified()->create())
            ->test('pages::gio-hang')->call('datHang')->assertRedirect(route('verification.notice'));

        $this->assertSame(0, DB::table('don_hang')->count());
    }

    public function test_dat_hang_tao_don_dong_va_thanh_toan_thu_ho(): void
    {
        $khach = User::factory()->create();
        GioHang::them($this->bienThe);
        GioHang::them($this->bienThe);

        $this->dien($khach)->call('datHang')->assertHasNoErrors()->assertRedirect();

        $don = DB::table('don_hang')->sole();
        $this->assertSame(['truc_tuyen', 'cho_xac_nhan', $khach->id], [$don->kenh, $don->trang_thai, (int) $don->nguoi_tao_id]);
        $this->assertSame($this->donVi('A02'), (int) $don->don_vi_id);
        $this->assertSame('0912345678', $don->so_dien_thoai_nhan);
        $gia = (int) DB::table('bien_the')->where('id', $this->bienThe)->value('gia_ban');
        $this->assertSame(2 * $gia, (int) $don->tong_tien);
        // iPhone co bao hanh: moi may mot dong, gia von lay tu ton kho.
        $this->assertSame([1, 1], DB::table('chi_tiet_don_hang')->pluck('so_luong')->map(fn ($s) => (int) $s)->all());
        $this->assertSame(1000, (int) DB::table('chi_tiet_don_hang')->value('gia_von'));
        $thanhToan = DB::table('thanh_toan')->sole();
        $this->assertSame(['thu_ho', 'cho_thanh_toan', 2 * $gia], [$thanhToan->hinh_thuc, $thanhToan->trang_thai, (int) $thanhToan->so_tien]);
        // Khong tru ton, khong lien ket tai khoan voi so chua xac minh.
        $this->assertSame(5, (int) DB::table('ton_kho')->value('so_luong'));
        $this->assertNull(DB::table('khach_hang')->where('id', $don->khach_hang_id)->value('tai_khoan_id'));
        $this->assertSame([], GioHang::lay());
    }

    public function test_khach_da_dat_hang_xoa_duoc_tai_khoan_va_don_van_con(): void
    {
        $khach = User::factory()->create();
        GioHang::them($this->bienThe);
        $this->dien($khach)->call('datHang')->assertHasNoErrors();

        Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser')
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertModelMissing($khach);
        $don = DB::table('don_hang')->sole();
        $this->assertSame([null, '0912345678', 'cho_xac_nhan'], [$don->nguoi_tao_id, $don->so_dien_thoai_nhan, $don->trang_thai]);

        // Nhan vien da lap don tai quay thi van khong xoa duoc.
        $nhanVien = User::factory()->create();
        DB::table('don_hang')->update(['kenh' => 'tai_quay', 'nguoi_tao_id' => $nhanVien->id]);
        $this->assertThrows(fn () => $nhanVien->delete(), QueryException::class);
    }

    public function test_bam_dup_chi_tao_mot_don(): void
    {
        $khach = User::factory()->create();
        GioHang::them($this->bienThe);
        $gio = GioHang::lay();
        $this->dien($khach)->call('datHang')->assertHasNoErrors();

        session(['gio_hang' => $gio]);
        $this->dien($khach)->call('datHang')->assertHasErrors('dat_hang');

        $this->assertSame(1, DB::table('don_hang')->count());
    }

    public function test_chua_chon_noi_giao_thi_gio_dien_san_phuong_dang_xem_va_dat_duoc(): void
    {
        GioHang::them($this->bienThe);

        Livewire::actingAs(User::factory()->create())->test('pages::gio-hang')
            ->set('ten', 'Nguyễn An')->set('so_dien_thoai', '0912345678')->set('dia_chi', '1 Cầu Giấy')
            ->call('datHang')->assertHasNoErrors();

        $this->assertSame(1, DB::table('don_hang')->count());
        $this->assertNull(session('gio_hang_nhap'));
    }

    public function test_khach_chua_dang_nhap_thay_du_bieu_mau_va_chu_da_go_con_nguyen(): void
    {
        $caiDat = app(BusinessSettings::class);
        $caiDat->nhan_tien_ngan_hang = '970436';
        $caiDat->nhan_tien_so_tai_khoan = '0011001234567';
        $caiDat->nhan_tien_chu_tai_khoan = 'CONG TY KHOI NGHIEP';
        $caiDat->save();
        GioHang::them($this->bienThe);

        Livewire::test('pages::gio-hang')
            ->assertSee('Tên người nhận')->assertSee('Trả khi nhận hàng')->assertSee('Chuyển khoản QR')
            ->assertSee('Tiếp tục: đăng nhập để xác nhận đơn')
            ->set('ten', 'Nguyễn An')->set('so_dien_thoai', '0912345678')->set('dia_chi', '1 Cầu Giấy')->set('cachTra', 'qr')
            ->call('datHang')->assertRedirect(route('login'));

        Livewire::actingAs(User::factory()->create(['name' => 'Tên tài khoản']))->test('pages::gio-hang')
            ->assertSet('ten', 'Nguyễn An')->assertSet('so_dien_thoai', '0912345678')
            ->assertSet('dia_chi', '1 Cầu Giấy')->assertSet('cachTra', 'qr');
    }

    public function test_thong_tin_sai_khong_tao_don(): void
    {
        GioHang::them($this->bienThe);

        Livewire::actingAs(User::factory()->create())->test('pages::gio-hang')
            ->set('ten', '')->set('so_dien_thoai', '123')->set('dia_chi', '')
            ->call('datHang')
            ->assertHasErrors(['ten', 'so_dien_thoai', 'dia_chi']);

        $this->assertSame(0, DB::table('don_hang')->count());
    }

    public function test_gia_doi_thi_bao_tong_moi_va_bam_lai_moi_dat(): void
    {
        GioHang::them($this->bienThe);
        $trang = $this->dien(User::factory()->create());
        DB::table('bien_the')->where('id', $this->bienThe)->update(['gia_ban' => 1_000_000]);

        $trang->call('datHang')->assertHasErrors('dat_hang')->assertSet('tongDaXem', 1_000_000);
        $this->assertSame(0, DB::table('don_hang')->count());

        $trang->call('datHang')->assertHasNoErrors();
        $this->assertSame(1_000_000, (int) DB::table('don_hang')->value('tong_tien'));
    }

    public function test_chon_cua_hang_xa_hon_khi_cua_hang_gan_thieu_mon(): void
    {
        $sac = $this->bienTheCua('iphone-air-256gb');
        $this->ton('A01', $this->bienThe, 5);
        $this->ton('A01', $sac, 5);
        GioHang::them($this->bienThe);
        GioHang::them($sac);

        $this->dien(User::factory()->create())->call('datHang')->assertHasNoErrors();

        $this->assertSame($this->donVi('A01'), (int) DB::table('don_hang')->value('don_vi_id'));
    }

    public function test_khong_cua_hang_nao_du_thi_chi_ra_mon_thieu(): void
    {
        $air = $this->bienTheCua('iphone-air-256gb');
        // Chi co o TP.HCM, ngoai ban kinh giao cua Cau Giay.
        $this->ton('A11', $air, 5);
        GioHang::them($this->bienThe);
        GioHang::them($air);

        $trang = $this->dien(User::factory()->create())->call('datHang')->assertHasErrors('dat_hang');

        $loi = $trang->errors()->first('dat_hang');
        $this->assertStringContainsString('iPhone Air', $loi);
        $this->assertStringNotContainsString('iPhone 17', $loi);
        $this->assertSame(0, DB::table('don_hang')->count());
        // Khoa duoc nha khi that bai, nen dat lai duoc ngay.
        $this->assertTrue(Cache::lock('dat-hang:'.auth()->id(), 1)->get());
    }

    public function test_chua_chon_noi_giao_thi_khong_dat_duoc(): void
    {
        GioHang::them($this->bienThe);
        $trang = $this->dien(User::factory()->create());
        NoiGiao::chon(0);

        $trang->call('datHang')->assertHasErrors('noi_giao')->assertSee('Chọn tỉnh và phường nhận hàng');
        $this->assertSame(0, DB::table('don_hang')->count());

        // Khach khong cho biet vi tri: chon phuong la dat duoc.
        Livewire::test('noi-giao')->set('tinh', '1')->set('phuong', '166')->assertDispatched('doi-noi-giao');
        $trang->dispatch('doi-noi-giao')->assertHasNoErrors()->call('datHang')->assertHasNoErrors();
        $don = DB::table('don_hang')->sole();
        $this->assertEqualsWithDelta([21.0309, 105.788], [(float) $don->vi_do_giao, (float) $don->kinh_do_giao], 0.00001);
    }

    public function test_noi_giao_ngoai_100_km_thi_bao_khong_giao_duoc(): void
    {
        GioHang::them($this->bienThe);
        $trang = $this->dien(User::factory()->create());
        NoiGiao::chon($this->phuong('Cà Mau'));

        $trang->call('datHang')->assertHasErrors('dat_hang');
        $this->assertStringContainsString('cách mọi cửa hàng từ 100 km', $trang->errors()->first('dat_hang'));
        $this->assertSame(0, DB::table('don_hang')->count());
        Livewire::test('noi-giao')->assertSee('cách mọi cửa hàng từ 100 km');
    }

    public function test_gio_noi_cua_hang_se_giao_khop_voi_luc_dat_va_khong_ghi_gi(): void
    {
        // A01 gan hon nhung khong co mon, nen phai noi cua hang co du hang.
        GioHang::them($this->bienThe);
        $ten = DB::table('org_units')->where('code', 'A02')->value('name');

        $trang = $this->dien(User::factory()->create())
            ->assertSee('Tổng cộng')->assertSee('Giao đến đâu?')
            ->assertSeeHtmlInOrder(['Giao bởi', e($ten), 'cửa hàng gọi xác nhận trước khi giao']);
        $this->assertSame(0, DB::table('don_hang')->count());

        $trang->call('datHang')->assertHasNoErrors();
        $this->assertSame($this->donVi('A02'), (int) DB::table('don_hang')->value('don_vi_id'));
    }

    public function test_gio_bao_thieu_ngay_canh_mon(): void
    {
        $air = $this->bienTheCua('iphone-air-256gb');
        GioHang::them($air);
        GioHang::them($this->bienThe);

        $trang = $this->dien(User::factory()->create())
            ->assertDontSee('Giao bởi')->assertSee('có đủ cả giỏ');
        $this->assertSame([$air], $trang->instance()->giaoHang['thieu']);
        $this->assertSame(1, substr_count($trang->html(), 'Không đủ hàng để giao cùng giỏ này'));
    }

    public function test_bo_mon_roi_hoan_tac_thi_mon_tro_lai_dung_so_luong(): void
    {
        GioHang::them($this->bienThe);
        GioHang::dat($this->bienThe, 3);

        $trang = $this->dien(User::factory()->create())
            ->call('doiSoLuong', $this->bienThe, 0)
            ->assertSee('Giỏ hàng đang trống')->assertSee('Đã bỏ')->assertSee('Hoàn tác');
        $this->assertSame([], GioHang::lay());

        $trang->call('hoanTac')->assertHasNoErrors()->assertDontSee('Đã bỏ');
        $this->assertSame([$this->bienThe => 3], GioHang::lay());

        // Mon ngung ban giua chung thi noi ro, khong im lang.
        $trang->call('doiSoLuong', $this->bienThe, 0);
        DB::table('bien_the')->where('id', $this->bienThe)->update(['dang_hoat_dong' => false]);
        $trang->call('hoanTac')->assertHasErrors('hoan_tac');
        $this->assertSame([], GioHang::lay());
    }

    private function phuong(string $tinh): int
    {
        return (int) array_key_first(TinhPhuong::phuong((int) array_search($tinh, TinhPhuong::tinh(), true)));
    }

    private function dien(User $khach): Testable
    {
        // Phuong Cau Giay.
        NoiGiao::chon(166);

        return Livewire::actingAs($khach)->test('pages::gio-hang')
            ->set('ten', 'Nguyễn An')->set('so_dien_thoai', '+84 912 345 678')->set('dia_chi', '1 Cầu Giấy');
    }

    private function bienTheCua(string $duongDan): int
    {
        return (int) DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('san_pham.duong_dan', $duongDan)->orderBy('bien_the.id')->value('bien_the.id');
    }

    private function donVi(string $ma): int
    {
        return (int) DB::table('org_units')->where('code', $ma)->value('id');
    }

    private function ton(string $ma, int $bienThe, int $soLuong): void
    {
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe, 'so_luong' => $soLuong, 'gia_von_binh_quan' => 1000]);
    }
}
