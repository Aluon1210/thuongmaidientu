<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Filament\Pages\DoiChieuChuyenKhoan;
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
 * Chuyen khoan go tay: ma khong trung va doi chieu sao ke.
 */
class DoiChieuChuyenKhoanTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    private int $don;

    private TienVe $khoan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 500_000]);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0]);
        $this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($this->thuNgan);
        app(CaLamViec::class)->mo($this->thuNgan, 0);

        $this->go('FT0001');
        $this->don = app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 1],
            'tong_da_xem' => 500_000,
            'khoan_tra' => [['hinh_thuc' => 'chuyen_khoan', 'so_tien' => 500_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'ma_ck' => 'TQAAAAAAAA',
        ])->id;
        $this->khoan = TienVe::query()->sole();
    }

    private function go(string $ma, ?User $nguoi = null): TienVe
    {
        return app(DoiChieuTienVe::class)->nhan(500_000, 'TQAAAAAAAA', $ma, $nguoi ?? $this->thuNgan);
    }

    private function loi(string $ma): string
    {
        try {
            $this->go($ma);
        } catch (ValidationException $loi) {
            return $loi->errors()['ma_giao_dich'][0];
        }
        $this->fail('Mã trùng mà vẫn ghi được.');
    }

    private function vao(string $email, string $ma): User
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->actingAs($nguoi);

        return $nguoi;
    }

    public function test_ma_trung_bi_chan_va_neu_don_da_dung(): void
    {
        $cau = 'đơn DH'.str_pad((string) $this->don, 6, '0', STR_PAD_LEFT);
        $this->assertStringContainsString($cau, $this->loi(' ft 00 01 '));

        // Ma da ghi cho khoan hoan tien cung khong dung lai duoc.
        DB::table('thanh_toan')->insert(['don_hang_id' => $this->don, 'hinh_thuc' => 'chuyen_khoan', 'so_tien' => -1000, 'ma_giao_dich' => 'HOAN01']);
        $this->assertStringContainsString($cau, $this->loi('hoan01'));

        $this->go('FT0002');
        $this->assertStringContainsString('chưa gắn đơn', $this->loi('FT0002'));
        $this->assertSame(2, TienVe::query()->count());
    }

    public function test_ke_toan_danh_dau_khong_thay_roi_khop_khong_doi_don_va_tien(): void
    {
        $truoc = [DB::table('don_hang')->find($this->don), DB::table('thanh_toan')->get()->all()];
        $keToan = $this->vao('ketoan@example.com', 'DN');

        $man = Livewire::test(DoiChieuChuyenKhoan::class)->assertCanSeeTableRecords([$this->khoan])
            ->callAction(TestAction::make('khongThay')->table($this->khoan), [])->assertHasFormErrors(['ghi_chu' => 'required']);
        $man->unmountAction()->callAction(TestAction::make('khongThay')->table($this->khoan), ['ghi_chu' => 'Sao kê không có'])->assertHasNoFormErrors();

        $this->khoan->refresh();
        $this->assertSame(['khong_thay', 500_000, $keToan->id], [$this->khoan->doi_chieu, $this->khoan->so_tien, (int) $this->khoan->getAttribute('nguoi_doi_chieu_id')]);
        $this->assertNotNull($this->khoan->doi_chieu_luc);
        $this->assertSame('1', DoiChieuChuyenKhoan::getNavigationBadge());

        Livewire::test(DoiChieuChuyenKhoan::class)->assertCanSeeTableRecords([$this->khoan])
            ->assertActionHidden(TestAction::make('khongThay')->table($this->khoan))
            ->callAction(TestAction::make('daKhop')->table($this->khoan))
            ->assertCanNotSeeTableRecords([$this->khoan]);

        $this->assertSame('khop', $this->khoan->refresh()->doi_chieu);
        // Khop la cuoi.
        $this->assertFalse(app(DoiChieuTienVe::class)->doiChieuSaoKe($this->khoan->id, $keToan, false, 'x'));
        $this->assertEquals($truoc, [DB::table('don_hang')->find($this->don), DB::table('thanh_toan')->get()->all()]);
        $this->assertSame(2, DB::table('activity_log')->where('event', 'doi_chieu')->count());
    }

    public function test_quan_ly_cua_hang_chi_xem_trong_pham_vi(): void
    {
        // Quan ly mien: xem duoc cua hang A02, khong o don vi goc nen khong bam duoc.
        $this->vao('ql.mienbac@example.com', 'A-MB');
        Livewire::test(DoiChieuChuyenKhoan::class)->assertCanSeeTableRecords([$this->khoan])
            ->assertActionHidden(TestAction::make('daKhop')->table($this->khoan))
            ->assertActionHidden(TestAction::make('khongThay')->table($this->khoan));

        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(DoiChieuChuyenKhoan::class)->assertCanNotSeeTableRecords([$this->khoan])->assertSee('Không có khoản nào cần đối chiếu');
    }

    public function test_thu_ngan_khong_mo_duoc_trang(): void
    {
        $this->vao('thungan.a01@example.com', 'A01');
        $this->get(DoiChieuChuyenKhoan::getUrl(panel: 'admin'))->assertForbidden();
        $this->assertFalse(DoiChieuChuyenKhoan::canAccess());
    }

    public function test_ngan_hang_bao_dung_ma_va_so_tien_thi_tu_khop(): void
    {
        app(DoiChieuTienVe::class)->nhan(499_000, 'x', 'FT0001');
        $this->assertNull($this->khoan->refresh()->doi_chieu);

        app(DoiChieuTienVe::class)->nhan(500_000, 'x', 'ft0001');
        $this->assertSame(['khop', null], [$this->khoan->refresh()->doi_chieu, $this->khoan->getAttribute('nguoi_doi_chieu_id')]);
        $this->assertSame(1, TienVe::query()->count());
    }
}
