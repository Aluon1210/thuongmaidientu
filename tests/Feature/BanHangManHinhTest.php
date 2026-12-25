<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh ban tai quay (QUAY-02). Luat tim hang, gia, so con da co o HangTaiQuayTest.
 */
class BanHangManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private const MA = '8930000000017';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => self::MA, 'gia_ban' => 120_000]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** @return Testable<BanHang> */
    private function trang(string $email = 'ql.a01@example.com', string $ma = 'A02'): Testable
    {
        $this->actingAs($this->lamViec($email, $ma));

        return Livewire::test(BanHang::class);
    }

    private function khoa(string $email = 'ql.a01@example.com', string $ma = 'A02'): string
    {
        return 'gio_quay.'.session()->getId().'.'.$this->nhanVien($email)->id.'.'.$this->donVi($ma);
    }

    private function ten(int $bienThe): string
    {
        return (string) DB::table('san_pham')->join('bien_the', 'bien_the.san_pham_id', '=', 'san_pham.id')->where('bien_the.id', $bienThe)->value('san_pham.ten');
    }

    public function test_quet_trung_cong_so_luong_va_gia_lay_tu_may_chu(): void
    {
        $trang = $this->trang()
            ->assertSee('Giỏ đang trống')
            ->assertSee('Bạn chưa mở ca.')
            ->call('quet', self::MA)
            ->call('quet', ' '.self::MA."\n")
            ->assertSee('Đã thêm')
            ->assertSee('240.000đ');

        $this->assertSame([$this->op => 2], Cache::get($this->khoa()));

        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 150_000]);
        $trang->call('$refresh')->assertSee('300.000đ')->assertDontSee('240.000đ');
    }

    public function test_ma_la_hoac_het_hang_thi_bao_ro_va_gio_giu_nguyen(): void
    {
        $trang = $this->trang()->call('quet', self::MA);

        $trang->call('quet', 'KHONG-CO')->assertSee('Chưa thêm')->assertSee('Không tìm thấy mã');
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->may])->update(['so_luong' => 0]);
        $trang->call('tang', $this->may)->assertSee('đã hết hàng');

        $this->assertSame([$this->op => 1], Cache::get($this->khoa()));
    }

    public function test_so_luong_sai_hoac_qua_so_con_thi_giu_so_cu(): void
    {
        $trang = $this->trang()->call('quet', self::MA);

        foreach (['abc', '0', '-1', '1.5', '10001', ''] as $sai) {
            $trang->call('doiSoLuong', $this->op, $sai)->assertSee('Số lượng là số nguyên')->assertReturned(1);
        }
        $trang->call('doiSoLuong', $this->op, 6)->assertSee('chỉ còn 5')->assertReturned(1)
            ->call('doiSoLuong', $this->op, '5')->assertReturned(5)
            ->call('tang', $this->op)->assertSee('chỉ còn 5');

        $this->assertSame([$this->op => 5], Cache::get($this->khoa()));
    }

    public function test_so_con_it_di_thi_bao_tren_dong_va_van_giam_duoc(): void
    {
        $trang = $this->trang()->call('quet', self::MA)->call('doiSoLuong', $this->op, 3);
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->update(['so_luong' => 1]);

        $trang->call('$refresh')->assertSee('chỉ còn 1')
            ->call('giam', $this->op);
        $this->assertSame([$this->op => 2], Cache::get($this->khoa()));

        $trang->call('giam', $this->op)->call('giam', $this->op);
        $this->assertSame([$this->op => 1], Cache::get($this->khoa()), 'Nut bot khong xoa dong.');
    }

    public function test_tim_theo_ten_roi_chon_xoa_dong_va_xoa_ca_gio_co_hoi_lai(): void
    {
        $trang = $this->trang()
            ->set('tuKhoa', $this->ten($this->op))
            ->assertSee('còn 5')
            ->call('chon', $this->op)
            ->assertSet('tuKhoa', '')
            ->call('tang', $this->may)
            ->call('xoa', $this->may);
        $this->assertSame([$this->op => 1], Cache::get($this->khoa()));

        $trang->set('tuKhoa', 'khong-co-mon-nay')->assertSee('Không có mặt hàng nào khớp');

        $trang->mountAction('xoaGio')->assertMountedActionModalSee('Xóa cả giỏ?');
        $this->assertSame([$this->op => 1], Cache::get($this->khoa()));
        $trang->callMountedAction()->assertSee('Giỏ đang trống');
        $this->assertSame([], Cache::get($this->khoa()));
    }

    public function test_tai_lai_con_gio_nguoi_khac_va_cua_hang_khac_khong_thay(): void
    {
        $this->nhanVien('thungan.a01@example.com')->assignments()->create([
            'org_unit_id' => $this->donVi('A02'),
            'role_id' => DB::table('roles')->where('name', 'Thu ngân')->value('id'),
        ]);
        $this->trang()->call('quet', self::MA);

        $this->trang()->assertSee($this->ten($this->op));
        $this->trang('thungan.a01@example.com', 'A02')->assertSee('Giỏ đang trống');
        $this->trang('ql.a01@example.com', 'A01')->assertSee('Giỏ đang trống');
    }

    public function test_hang_ngung_ban_bi_bo_khoi_gio_va_neu_ten(): void
    {
        $this->trang()->call('quet', self::MA)->call('tang', $this->may);
        DB::table('bien_the')->where('id', $this->op)->update(['dang_hoat_dong' => false]);

        $this->trang()->assertSee('Đã bỏ khỏi giỏ')->assertSee($this->ten($this->op));
        $this->assertSame([$this->may => 1], Cache::get($this->khoa()));
    }

    public function test_gio_day_thi_khong_them_mon_moi(): void
    {
        $trang = $this->trang();
        Cache::put($this->khoa(), array_fill_keys(range(900_001, 900_000 + HangTaiQuay::TOI_DA_DONG), 1));

        $trang->call('quet', self::MA)->assertSee('Một đơn tối đa 200 mặt hàng.');
    }

    public function test_khong_co_quyen_ban_thi_khong_vao_duoc(): void
    {
        $this->actingAs($this->lamViec('thukho.a01@example.com', 'A01'));
        $this->assertFalse(BanHang::canAccess());
        Livewire::test(BanHang::class)->assertForbidden();

        $this->trang('chu@example.com', 'DN')->assertSee('cửa hàng')->assertDontSee('Quét mã');
    }

    public function test_thu_tien_ra_mot_don_xoa_gio_va_bam_lai_khong_ra_don_thu_hai(): void
    {
        $trang = $this->trang();
        app(CaLamViec::class)->mo($this->nhanVien('ql.a01@example.com'), 0);

        $trang->call('quet', self::MA)->assertSet('nguoiBan', $this->nhanVien('ql.a01@example.com')->id)
            ->set('tienKhachDua', '200.000')
            ->call('thuTien', 120_000)
            ->assertSee('Đã bán')->assertSee('Tiền thối 80.000đ')->assertSee('Giỏ đang trống')
            ->call('thuTien', 120_000);

        $this->assertSame(1, DB::table('don_hang')->where('kenh', 'tai_quay')->count());
    }

    public function test_thu_tien_bi_tu_choi_thi_gio_giu_nguyen_va_bao_tai_o(): void
    {
        $trang = $this->trang();
        app(CaLamViec::class)->mo($this->nhanVien('ql.a01@example.com'), 0);

        $trang->call('quet', self::MA)->set('tienKhachDua', '1000')->call('thuTien', 120_000)
            ->assertHasErrors('tien_khach_dua')->assertSee('Chưa thu tiền');

        $this->assertSame([$this->op => 1], Cache::get($this->khoa()));
        $this->assertSame(0, DB::table('don_hang')->where('kenh', 'tai_quay')->count());
    }

    public function test_giam_gia_hien_tong_sau_giam_va_hoi_ly_do(): void
    {
        $man = $this->trang();
        app(CaLamViec::class)->mo($this->nhanVien('ql.a01@example.com'), 0);
        $man->call('quet', self::MA)
            ->set('kieuGiam', 'phan_tram')->set('giamGia', '50')
            ->assertSee('Khách phải trả')->assertSee('Lý do giảm')
            ->set('tienKhachDua', '100000')
            ->call('thuTien', 60_000)->assertHasErrors('ly_do_giam_gia')
            ->set('lyDoGiam', 'Hàng trưng bày')
            ->call('thuTien', 60_000)->assertHasNoErrors()
            ->assertSet('giamGia', '')->assertSet('lyDoGiam', '');

        $this->assertSame(60_000, (int) DB::table('don_hang')->where('kenh', 'tai_quay')->value('tong_tien'));
    }
}
