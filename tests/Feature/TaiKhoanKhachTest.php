<?php

namespace Tests\Feature;

use App\Modules\KhachHang\Notifications\MaXacMinhSo;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class TaiKhoanKhachTest extends TestCase
{
    use RefreshDatabase;

    private const SO = '0912345678';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Notification::fake();
    }

    public function test_chua_dang_nhap_bi_dua_toi_dang_nhap(): void
    {
        foreach ([route('tai-khoan'), route('thanh-vien'), route('don-hang'), route('don-hang.xem', 1)] as $duongDan) {
            $this->get($duongDan)->assertRedirect(route('login'));
        }
    }

    public function test_sai_mat_khau_bao_loi_tieng_viet(): void
    {
        $khach = User::factory()->create();

        $this->post(route('login.store'), ['email' => $khach->email, 'password' => 'sai'])
            ->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập tài khoản');
        $this->get(route('register'))->assertOk()->assertSee('Tạo tài khoản');
    }

    public function test_sua_ho_ten_va_doi_email_phai_xac_nhan_lai(): void
    {
        $khach = User::factory()->create();

        Livewire::actingAs($khach)->test('pages::tai-khoan')
            ->set('name', 'Tên Mới')->set('email', 'MOI@example.com')
            ->set('so_dien_thoai', '0987 654 321')->set('dia_chi', '2 Hàng Bài')
            ->set('current_password', 'password')
            ->call('luu')->assertHasNoErrors()->assertSet('current_password', '');

        $this->assertSame(['0987654321', '2 Hàng Bài'], [$khach->fresh()->so_dien_thoai, $khach->fresh()->dia_chi]);

        $khach->refresh();
        $this->assertSame(['Tên Mới', 'moi@example.com', null], [$khach->name, $khach->email, $khach->email_verified_at]);
    }

    public function test_doi_email_phai_nhap_dung_mat_khau_con_sua_ten_thi_khong(): void
    {
        $khach = User::factory()->create(['email' => 'cu@example.com']);

        $trang = Livewire::actingAs($khach)->test('pages::tai-khoan')
            ->set('so_dien_thoai', '0987654321')->set('dia_chi', '2 Hàng Bài')
            ->set('name', 'Tên Mới')->assertDontSee('Mật khẩu hiện tại')
            ->call('luu')->assertHasNoErrors();

        $trang->set('email', 'ke-khac@example.com')->assertSee('Mật khẩu hiện tại')
            ->call('luu')->assertHasErrors(['current_password' => 'required'])
            ->set('current_password', 'sai')
            ->call('luu')->assertHasErrors(['current_password' => 'current_password']);

        $this->assertSame(['Tên Mới', 'cu@example.com'], [$khach->fresh()->name, $khach->fresh()->email]);
    }

    public function test_nhap_dung_ma_thi_lien_ket_va_luu_duoc_dia_chi(): void
    {
        $khach = User::factory()->create();
        $trang = $this->guiMa($khach);

        $trang->set('ma', $this->maDaGui())->call('xacNhan')->assertHasNoErrors()->assertSee('Đã xác minh');
        $trang->set('so_dien_thoai', self::SO)->set('dia_chi', '1 Cầu Giấy')->assertSee('Ngày sinh')
            ->set('ngay_sinh', now()->addDay()->format('Y-m-d'))->call('luu')->assertHasErrors('ngay_sinh')
            ->set('ngay_sinh', '1990-05-01')->call('luu')->assertHasNoErrors();

        $dong = DB::table('khach_hang')->sole();
        $this->assertSame([self::SO, $khach->id, '1 Cầu Giấy', '1990-05-01'], [$dong->so_dien_thoai, (int) $dong->tai_khoan_id, $dong->dia_chi, $dong->ngay_sinh]);
    }

    public function test_sai_nam_lan_thi_ma_bi_huy(): void
    {
        $trang = $this->guiMa(User::factory()->create());

        for ($i = 0; $i < 5; $i++) {
            $trang->set('ma', '000000')->call('xacNhan')->assertHasErrors('ma');
        }
        $trang->set('ma', $this->maDaGui())->call('xacNhan')->assertHasErrors('ma');

        $this->assertSame(0, DB::table('khach_hang')->count());
    }

    public function test_ma_het_han_sau_nam_phut(): void
    {
        $trang = $this->guiMa(User::factory()->create());
        $ma = $this->maDaGui();
        $this->travel(6)->minutes();

        $trang->set('ma', $ma)->call('xacNhan')->assertHasErrors('ma');
        $this->assertSame(0, DB::table('khach_hang')->count());
    }

    public function test_gui_ma_bi_gioi_han_theo_so(): void
    {
        $this->guiMa(User::factory()->create());

        // Tai khoan khac, cung so: van phai doi.
        $this->guiMa(User::factory()->create(), false)->assertHasErrors('so');
    }

    public function test_so_cua_tai_khoan_khac_khong_bi_chiem(): void
    {
        $chu = User::factory()->create();
        $khachHang = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => self::SO, 'ten' => 'Chủ cũ', 'tai_khoan_id' => $chu->id]);
        $don = $this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $khachHang]);

        // Co ca hoa don cua so do van khong lay duoc so cua tai khoan khac.
        $this->guiMa(User::factory()->create(), true, TienIch::ma($don))
            ->set('ma', $this->maDaGui())->call('xacNhan')
            ->assertHasErrors('so');

        $this->assertSame($chu->id, (int) DB::table('khach_hang')->value('tai_khoan_id'));
    }

    public function test_thu_gui_toi_email_cua_tai_khoan_va_co_ma(): void
    {
        $khach = User::factory()->create();
        $this->guiMa($khach)->assertSee('Đã gửi mã tới '.$khach->email);

        Notification::assertSentTo($khach, MaXacMinhSo::class, fn (MaXacMinhSo $thu): bool => str_contains((string) $thu->toMail()->render(), $thu->ma));
    }

    public function test_so_da_co_ho_so_phai_co_hoa_don_tai_quay_cua_dung_so_do(): void
    {
        $khach = User::factory()->create();
        $an = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => self::SO, 'ten' => 'An']);
        $binh = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0987654321', 'ten' => 'Bình']);
        $dung = $this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $an]);
        // Don web dat ho bang so cua An, don cua nguoi khac, don chua xong: deu khong chung minh duoc.
        $sai = [
            '',
            (string) $dung,
            TienIch::ma($this->don(['kenh' => 'truc_tuyen', 'khach_hang_id' => $an, 'nguoi_tao_id' => $khach->id])),
            TienIch::ma($this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $binh])),
        ];

        foreach ($sai as $ma) {
            $this->guiMa($khach, false, $ma)->assertHasErrors('hoaDon');
        }
        Notification::assertNothingSent();

        $this->guiMa($khach, true, strtolower(TienIch::ma($dung)))
            ->set('ma', $this->maDaGui())->call('xacNhan')->assertHasNoErrors();
        $this->assertSame($khach->id, (int) DB::table('khach_hang')->where('id', $an)->value('tai_khoan_id'));
    }

    public function test_do_ma_hoa_don_bi_chan_sau_nam_lan_moi_ngay(): void
    {
        $an = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => self::SO, 'ten' => 'An']);
        $don = $this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $an]);

        // Moi lan mot tai khoan khac: han muc tinh ca theo so.
        for ($i = 0; $i < 5; $i++) {
            $this->guiMa(User::factory()->create(), false, 'DH999999')->assertHasErrors('hoaDon');
        }
        $this->guiMa(User::factory()->create(), false, TienIch::ma($don))->assertHasErrors('so');
        Notification::assertNothingSent();
    }

    public function test_ho_so_ghi_dung_email_hoac_chi_co_don_minh_dat_thi_khong_can_hoa_don(): void
    {
        $khach = User::factory()->create();
        DB::table('khach_hang')->insert(['so_dien_thoai' => self::SO, 'ten' => 'An', 'email' => strtoupper($khach->email)]);
        $this->guiMa($khach)->set('ma', $this->maDaGui())->call('xacNhan')->assertHasNoErrors();

        $khac = User::factory()->create();
        $binh = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0987654321', 'ten' => 'Bình']);
        $this->don(['kenh' => 'truc_tuyen', 'khach_hang_id' => $binh, 'nguoi_tao_id' => $khac->id]);
        Livewire::actingAs($khac)->test('pages::tai-khoan')->set('so', '0987654321')->call('guiMa')->assertHasNoErrors();
    }

    public function test_so_co_don_moi_trong_luc_cho_ma_thi_khong_lien_ket(): void
    {
        $trang = $this->guiMa(User::factory()->create());
        $an = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => self::SO, 'ten' => 'An']);
        $this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $an]);

        $trang->set('ma', $this->maDaGui())->call('xacNhan')->assertHasErrors('hoaDon');
        $this->assertNull(DB::table('khach_hang')->value('tai_khoan_id'));
    }

    public function test_doi_email_trong_luc_cho_ma_khong_mo_duoc_ho_so_nguoi_khac(): void
    {
        $khach = User::factory()->create();
        $trang = $this->guiMa($khach);
        DB::table('khach_hang')->insert(['so_dien_thoai' => self::SO, 'ten' => 'An', 'email' => 'an@example.com']);
        $khach->forceFill(['email' => 'an@example.com'])->save();

        $trang->set('ma', $this->maDaGui())->call('xacNhan')->assertHasErrors('hoaDon');
    }

    public function test_gan_truoc_roi_bo_so_thi_khong_quay_lai_xem_duoc_don_cua_chu_that(): void
    {
        $khach = User::factory()->create();
        $lienKet = function (string $so) use ($khach): void {
            $trang = Livewire::actingAs($khach)->test('pages::tai-khoan')->set('so', $so)->call('guiMa')->assertHasNoErrors();
            $trang->set('ma', Notification::sent($khach, MaXacMinhSo::class)->last()->ma)->call('xacNhan')->assertHasNoErrors();
            $this->travel(2)->minutes();
        };
        $lienKet(self::SO);
        $lienKet('0987654321');

        $chuThat = DB::table('khach_hang')->where('so_dien_thoai', self::SO)->sole();
        $this->assertSame([null, null], [$chuThat->tai_khoan_id, $chuThat->email]);
        $this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $chuThat->id]);

        $this->guiMa($khach, false)->assertHasErrors('hoaDon');
    }

    public function test_gui_thu_hong_thi_bao_loi_va_khong_giu_ma(): void
    {
        Notification::swap(new ChannelManager($this->app));
        Mail::shouldReceive('mailer')->andThrow(new TransportException('hong'));
        $this->app->forgetInstance(MailChannel::class);

        $this->guiMa(User::factory()->create(), false)->assertHasErrors('so')->assertSet('daGui', false);
    }

    public function test_don_tai_quay_chi_hien_sau_khi_xac_minh_va_khong_lo_gia_von(): void
    {
        // Tu khai dung so luc dang ky van chua thay don: phai xac minh.
        $khach = User::factory()->create(['so_dien_thoai' => self::SO]);
        $khachQuay = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => self::SO, 'ten' => 'An']);
        $don = $this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $khachQuay]);
        DB::table('chi_tiet_don_hang')->insert([
            'don_hang_id' => $don, 'bien_the_id' => $this->bienThe(), 'ten_hang' => 'Ốp lưng', 'so_luong' => 1,
            'don_gia' => 150000, 'gia_von' => 98765, 'thue_suat' => '10', 'bao_hanh_den' => '2027-12-23',
        ]);

        $this->actingAs($khach)->get(route('don-hang'))->assertOk()->assertSee('Không có đơn nào');
        $this->actingAs($khach)->get(route('don-hang.xem', $don))->assertNotFound();

        DB::table('khach_hang')->where('id', $khachQuay)->update(['tai_khoan_id' => $khach->id]);

        $this->actingAs($khach)->get(route('don-hang'))->assertSee('DH'.str_pad((string) $don, 6, '0', STR_PAD_LEFT));
        $this->actingAs($khach)->get(route('don-hang.xem', $don))
            ->assertOk()->assertSee('Ốp lưng')->assertSee('23/12/2027')
            ->assertDontSee('98.765')->assertDontSee('98765')->assertDontSee('Người nhận');
    }

    public function test_don_nhan_vien_lap_tai_quay_khong_nam_trong_lich_su_cua_nhan_vien(): void
    {
        $thuNgan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $don = $this->don(['kenh' => 'tai_quay', 'nguoi_tao_id' => $thuNgan->id]);

        $this->actingAs($thuNgan)->get(route('don-hang.xem', $don))->assertNotFound();
    }

    public function test_khong_mo_duoc_don_web_cua_nguoi_khac(): void
    {
        $chu = User::factory()->create();
        $don = $this->don(['kenh' => 'truc_tuyen', 'nguoi_tao_id' => $chu->id, 'ten_nguoi_nhan' => 'An', 'dia_chi_giao' => '1 Cầu Giấy']);

        $this->actingAs($chu)->get(route('don-hang.xem', $don))->assertOk()->assertSee('1 Cầu Giấy');
        $this->actingAs(User::factory()->create())->get(route('don-hang.xem', $don))->assertNotFound();
    }

    public function test_loc_don_theo_tab_va_khoang_ngay_gio_viet_nam(): void
    {
        $this->travelTo('2026-12-23 05:00:00');
        $khach = User::factory()->create();
        $cua = ['kenh' => 'truc_tuyen', 'nguoi_tao_id' => $khach->id];
        $xong = $this->don($cua);
        $giao = $this->don($cua + ['trang_thai' => 'dang_giao']);
        $hong = $this->don($cua + ['trang_thai' => 'giao_that_bai']);
        $tra = $this->don($cua + ['don_goc_id' => $xong]);
        // 17:30 UTC ngay 30/11 la 00:30 ngay 01/12 o Viet Nam.
        $dem = $this->don($cua + ['created_at' => '2026-11-30 17:30:00']);
        $cu = $this->don($cua + ['created_at' => '2024-01-01 00:00:00']);
        $this->don(['kenh' => 'truc_tuyen', 'nguoi_tao_id' => User::factory()->create()->id]);

        $trang = Livewire::actingAs($khach)->test('pages::don-hang');
        $ids = fn (): array => array_column($trang->instance()->don->items(), 'id');

        $this->assertSame([$dem, $tra, $hong, $giao, $xong], $ids());
        $trang->set('tab', 'da-huy');
        $this->assertSame([$hong], $ids());
        $trang->set('tab', 'da-giao');
        $this->assertSame([$dem, $xong], $ids());
        $trang->set('tab', 'la')->assertSet('tab', 'tat-ca');

        $trang->set('tuNhap', '2026-12-01')->set('denNhap', '2026-12-01')->call('apDung')->assertHasNoErrors();
        $this->assertSame([$dem], $ids());
        $trang->set('tuNhap', '2026-12-02')->call('apDung')->assertHasErrors('denNhap')->assertSet('tu', '2026-12-01');
        $trang->set('tuNhap', '2024-01-01')->set('denNhap', '2024-01-01')->call('apDung');
        $this->assertSame([$cu], $ids());

        Livewire::actingAs($khach)->withQueryParams(['tu' => 'xx', 'den' => '2026-99-99'])->test('pages::don-hang')
            ->assertSee('Từ 23/12/2025 - 23/12/2026');
    }

    public function test_the_don_hien_mon_dau_so_mon_con_lai_va_diem_nam_o_the_thanh_vien(): void
    {
        $khach = User::factory()->create();
        $khachHang = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => self::SO, 'ten' => 'An', 'tai_khoan_id' => $khach->id]);
        $don = $this->don(['kenh' => 'tai_quay', 'khach_hang_id' => $khachHang]);
        $bienThe = $this->bienThe();
        $khac = DB::table('bien_the')->insertGetId(['san_pham_id' => DB::table('bien_the')->where('id', $bienThe)->value('san_pham_id'), 'ma_hang' => 'OP-2']);
        $this->datGia($khac, 150000);
        // Hai may cung loai nam hai dong chi tinh la mot mon.
        foreach ([[$bienThe, 'Ốp trong'], [$bienThe, 'Ốp trong'], [$khac, 'Ốp đen']] as [$id, $ten]) {
            DB::table('chi_tiet_don_hang')->insert(['don_hang_id' => $don, 'bien_the_id' => $id, 'ten_hang' => $ten, 'so_luong' => 1, 'don_gia' => 50000, 'gia_von' => 1, 'thue_suat' => '10']);
        }

        $this->actingAs($khach)->get(route('don-hang'))
            ->assertSee(['Ốp trong', 'và 1 món khác', 'Xem chi tiết', 'Đăng xuất'])
            ->assertDontSee('điểm tích lũy');

        DB::table('lich_su_diem')->insert(['khach_hang_id' => $khachHang, 'so_diem' => 1500, 'ly_do' => 'tich_diem', 'created_at' => now()]);
        $this->actingAs($khach)->get(route('tai-khoan'))->assertSee('điểm tích lũy')->assertSee('1.500');
    }

    private function guiMa(User $khach, bool $thanhCong = true, string $hoaDon = ''): Testable
    {
        $trang = Livewire::actingAs($khach)->test('pages::tai-khoan')->set('so', self::SO)->set('hoaDon', $hoaDon)->call('guiMa');

        return $thanhCong ? $trang->assertHasNoErrors() : $trang;
    }

    private function maDaGui(): string
    {
        $ma = '';
        Notification::assertSentTimes(MaXacMinhSo::class, 1);
        foreach (User::all() as $nguoi) {
            $ma = Notification::sent($nguoi, MaXacMinhSo::class)->first()?->ma ?? $ma;
        }

        return $ma;
    }

    /** @param  array<string, mixed>  $them */
    private function don(array $them): int
    {
        return DB::table('don_hang')->insertGetId($them + [
            'trang_thai' => 'hoan_thanh',
            'don_vi_id' => DB::table('org_units')->where('code', 'A01')->value('id'),
            'tien_hang' => 150000,
            'tong_tien' => 150000,
            'created_at' => now(),
        ]);
    }

    private function bienThe(): int
    {
        $sanPham = DB::table('san_pham')->insertGetId(['ten' => 'Ốp lưng', 'duong_dan' => 'op-lung-thu']);

        $id = DB::table('bien_the')->insertGetId(['san_pham_id' => $sanPham, 'ma_hang' => 'OP-1']);
        $this->datGia($id, 150000);

        return $id;
    }
}
