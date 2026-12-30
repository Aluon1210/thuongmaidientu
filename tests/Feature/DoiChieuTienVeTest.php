<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Filament\Pages\TienVeChuaKhop;
use App\Modules\ThanhToan\Models\TienVe;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Xac nhan tien da ve (the QUAY-16).
 */
class DoiChieuTienVeTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private const MA = '8930000000017';

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => self::MA]);
        $this->datGia($this->op, 500_000);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0]);
        $this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($this->thuNgan);
        app(CaLamViec::class)->mo($this->thuNgan, 0);
    }

    private function nhan(int $soTien, string $noiDung, string $ma): TienVe
    {
        return app(DoiChieuTienVe::class)->nhan($soTien, $noiDung, $ma);
    }

    private function ban(string $maCk): int
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 1],
            'tong_da_xem' => 500_000,
            'khoan_tra' => [['hinh_thuc' => 'chuyen_khoan', 'so_tien' => 500_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'ma_ck' => $maCk,
        ])->id;
    }

    private function khongBanDuoc(string $maCk): void
    {
        try {
            $this->ban($maCk);
            $this->fail('Chưa đủ tiền mà vẫn bán được.');
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey('khoan_tra', $loi->errors());
        }
        $this->assertSame(0, DB::table('don_hang')->where('kenh', 'tai_quay')->count());
        $this->assertSame(0, DB::table('thanh_toan')->where('hinh_thuc', 'chuyen_khoan')->count());
    }

    public function test_bao_lap_ba_lan_chi_ghi_mot_khoan_bam_tay_dung_lai_ma_bi_tu_choi(): void
    {
        foreach (range(1, 3) as $lan) {
            $this->nhan(500_000, 'MBVCB.123 tq7k2m9qxa chuyen tien', 'ft 2612220001');
        }
        $this->assertSame('TQ7K2M9QXA', TienVe::query()->sole()->ma_tham_chieu);

        $this->expectExceptionMessage('Mã giao dịch này đã dùng cho khoản');
        app(DoiChieuTienVe::class)->nhan(500_000, 'TQ7K2M9QXA', 'FT2612220001', $this->thuNgan);
    }

    public function test_thieu_mot_nghin_hoac_thua_thi_khong_tao_don(): void
    {
        $this->khongBanDuoc('TQAAAAAAAA');
        $this->nhan(499_000, 'TQAAAAAAAA', 'FT0001');
        $this->khongBanDuoc('TQAAAAAAAA');
        $this->nhan(2_000, 'TQAAAAAAAA', 'FT0002');
        $this->khongBanDuoc('TQAAAAAAAA');
        $this->assertSame(2, TienVe::query()->whereNull('don_hang_id')->count());
    }

    public function test_tien_hai_lan_du_thi_hoan_thanh_va_khong_dung_lai_duoc(): void
    {
        $this->nhan(499_000, 'TQBBBBBBBB', 'FT0001');
        $this->nhan(1_000, 'TQBBBBBBBB', 'FT0002');
        $don = $this->ban('TQBBBBBBBB');

        $this->assertSame(['FT0001', 'FT0002'], DB::table('thanh_toan')->where('don_hang_id', $don)->orderBy('id')->pluck('ma_giao_dich')->all());
        $this->assertSame(2, TienVe::query()->where('don_hang_id', $don)->count());

        DB::table('don_hang')->where('id', $don)->update(['kenh' => 'truc_tuyen']);
        DB::table('thanh_toan')->update(['hinh_thuc' => 'thu_ho']);
        $this->khongBanDuoc('TQBBBBBBBB');
    }

    public function test_khoan_da_xu_ly_khong_gan_vao_don(): void
    {
        $khoan = $this->nhan(500_000, 'TQCCCCCCCC', 'FT0001');
        $this->assertTrue(app(DoiChieuTienVe::class)->daXuLy($khoan->id, $this->thuNgan, 'Đã hoàn cho khách'));
        $this->assertFalse(app(DoiChieuTienVe::class)->daXuLy($khoan->id, $this->thuNgan, 'Lần hai'));
        $this->khongBanDuoc('TQCCCCCCCC');
    }

    public function test_trang_chua_khop_chi_don_vi_goc_co_quyen_va_danh_dau_da_xu_ly(): void
    {
        $khoan = $this->nhan(500_000, 'chuyen tien mua hang', 'FT0001');
        $daGan = $this->nhan(500_000, 'TQDDDDDDDD', 'FT0002');
        $this->ban('TQDDDDDDDD');

        Livewire::test(TienVeChuaKhop::class)->assertForbidden();

        $chu = User::query()->where('email', 'chu@example.com')->firstOrFail()->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
        $this->actingAs($chu);
        Livewire::test(TienVeChuaKhop::class)
            ->assertCanSeeTableRecords([$khoan])->assertCanNotSeeTableRecords([$daGan])
            ->assertSee('Nội dung không có mã')
            ->callAction(TestAction::make('daXuLy')->table($khoan), ['ghi_chu' => ''])->assertHasActionErrors(['ghi_chu'])->unmountAction()
            ->callAction(TestAction::make('daXuLy')->table($khoan), ['ghi_chu' => 'Hoàn cho khách'])->assertHasNoActionErrors()
            ->assertCanNotSeeTableRecords([$khoan]);
        $this->assertSame($chu->id, (int) $khoan->refresh()->getAttribute('nguoi_xu_ly_id'));
    }

    public function test_thong_bao_ngan_hang_dung_chu_ky_moi_ghi_bao_lap_khong_ghi_them(): void
    {
        // Than va chu ky dung nhu SePay gui.
        $than = (string) json_encode(['id' => 1, 'transferType' => 'in', 'transferAmount' => 500_000, 'content' => 'CK TQEEEEEEEE', 'referenceCode' => 'FT0001']);
        $luc = (string) time();
        $gui = fn (string $chuKy) => $this->call('POST', '/tien-ve/thong-bao', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_SEPAY_TIMESTAMP' => $luc, 'HTTP_X_SEPAY_SIGNATURE' => $chuKy], $than);
        $dung = 'sha256='.hash_hmac('sha256', $luc.'.'.$than, 'khoa-thu');

        config(['services.tien_ve.khoa' => '']);
        $gui($dung)->assertNotFound();

        config(['services.tien_ve.khoa' => 'khoa-thu']);
        $gui('')->assertUnauthorized();
        $gui('sha256='.hash_hmac('sha256', $luc.'.'.$than, 'khoa-khac'))->assertUnauthorized();
        $this->assertSame(0, TienVe::query()->count());

        $gui($dung)->assertOk()->assertJson(['moi' => true]);
        $gui($dung)->assertOk()->assertJson(['moi' => false]);
        $gui($dung)->assertOk();
        $this->assertSame(['ngan_hang', 'TQEEEEEEEE'], [TienVe::query()->sole()->nguon, TienVe::query()->sole()->ma_tham_chieu]);
    }

    public function test_man_hinh_ban_bam_da_nhan_tien_roi_thu(): void
    {
        $man = Livewire::test(BanHang::class)->call('quet', self::MA)->call('themKhoan')
            ->set('khoanKhac.0.so_tien', '500000')->assertSee('Đang chờ tiền chuyển khoản về')
            ->call('thuTien', 500_000)->assertHasErrors('khoan_tra')
            ->call('daNhanTien')->assertHasErrors('ma_giao_dich')
            ->set('maGiaoDich', 'ft999')->set('soTienVe', '499.000')->call('daNhanTien')->assertSee('còn thiếu 1.000 ₫')
            ->set('maGiaoDich', 'ft999')->set('soTienVe', '1000')->call('daNhanTien')->assertSee('đã dùng')
            ->set('maGiaoDich', 'ft1000')->set('soTienVe', '1000')->call('daNhanTien')->assertSee('Đã nhận tiền 500.000 ₫')
            ->call('thuTien', 500_000)->assertHasNoErrors();

        $this->assertNotNull($man->get('donVuaBan'));
        $this->assertSame([$this->thuNgan->id], TienVe::query()->pluck('nguoi_nhap_id')->unique()->all());
    }
}
