<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Support\MaQrChuyenKhoan;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Ma QR chuyen khoan tai quay (the QUAY-15). So tai khoan la so trong vi du cua tai lieu VietQR 1.0, khong phai cua ai.
 */
class MaQrChuyenKhoanTest extends TestCase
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
    }

    private function datTaiKhoan(): void
    {
        app(BusinessSettings::class)->fill(['nhan_tien_ngan_hang' => '970403', 'nhan_tien_so_tai_khoan' => '0011012345678', 'nhan_tien_chu_tai_khoan' => 'CONG TY MAU'])->save();
    }

    private function gioCoHang(): Testable
    {
        $this->actingAs($this->thuNgan);
        if (app(CaLamViec::class)->dangMo($this->thuNgan) === null) {
            app(CaLamViec::class)->mo($this->thuNgan, 0);
        }

        return Livewire::test(BanHang::class)->call('quet', self::MA);
    }

    private function chu(): User
    {
        return User::query()->where('email', 'chu@example.com')->firstOrFail()->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
    }

    private function soNhatKy(string $suKien): int
    {
        return DB::table('activity_log')->where('event', $suKien)->count();
    }

    public function test_ma_kiem_va_cau_truc_khop_vi_du_cua_tai_lieu_chuan(): void
    {
        // Muc 6.1.1, 6.1.3 cua tai lieu VietQR 1.0: ma kiem F4E5 va 2E2E do NAPAS cong bo.
        $this->assertSame('F4E5', MaQrChuyenKhoan::maKiem('00020101021138570010A00000072701270006970403011200110123456780208QRIBFTTA53037045802VN6304'));
        $dong = '00020101021238570010A00000072701270006970403011300110123456780208QRIBFTTA530370454061800005802VN';
        $this->assertSame('2E2E', MaQrChuyenKhoan::maKiem($dong.'62340107NPS68690819thanh toan don hang6304'));

        // Cung tai khoan va so tien voi vi du, chi khac truong 62; A38A tinh bang binascii.crc_hqx cua Python.
        $this->datTaiKhoan();
        $this->assertSame($dong.'62140810TQ7K2M9QXA6304A38A', MaQrChuyenKhoan::noiDung(180_000, 'TQ7K2M9QXA'));
    }

    public function test_tu_choi_so_tien_noi_dung_sai_va_khi_chua_dat_tai_khoan(): void
    {
        try {
            MaQrChuyenKhoan::noiDung(1000, 'DH000001');
            $this->fail('Chưa có tài khoản mà vẫn ra mã.');
        } catch (LogicException $loi) {
            $this->assertSame('Chưa đặt tài khoản nhận tiền.', $loi->getMessage());
        }

        $this->datTaiKhoan();
        foreach ([[0, 'DH1'], [-1, 'DH1'], [10_000_000_000_000, 'DH1'], [1, ''], [1, 'đơn 1'], [1, "DH1\n"], [1, str_repeat('A', 26)]] as [$tien, $ma]) {
            try {
                MaQrChuyenKhoan::noiDung($tien, $ma);
                $this->fail("Phải từ chối: {$tien} '{$ma}'");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_hop_thu_tien_hien_ma_dung_so_tien_cua_khoan_va_ghi_nhat_ky_don(): void
    {
        $this->datTaiKhoan();
        $man = $this->gioCoHang()->call('themKhoan')
            ->assertSee('Nhập số tiền chuyển khoản')
            ->set('tienKhachDua', '200000')
            ->set('khoanKhac.0.so_tien', '300.000');

        $ma = $man->viewData('noiDungCk');
        $this->assertMatchesRegularExpression('/\ATQ[A-Z0-9]{8}\z/', $ma);
        $this->assertSame(300_000, $man->viewData('maQr')[0]['so_tien']);
        $man->assertSeeHtml(MaQrChuyenKhoan::anh(MaQrChuyenKhoan::noiDung(300_000, $ma)))
            ->assertSee(['CONG TY MAU', 'Sacombank 0011012345678', $ma]);
        $this->assertSame(0, DB::table('don_hang')->where('kenh', 'tai_quay')->count(), 'Hiện mã không được tạo đơn.');

        // Tai lai trang: van ma do, vi khach co the da quet.
        $this->assertSame($ma, Livewire::test(BanHang::class)->call('themKhoan')->viewData('noiDungCk'));

        // Vuot so phai tra, bo trong hoac doi cach tra thi khong con ma.
        foreach (['500.001', '', 'abc'] as $sai) {
            $this->assertSame([], $man->set('khoanKhac.0.so_tien', $sai)->viewData('maQr'));
        }
        $this->assertSame([], $man->set('khoanKhac.0.so_tien', '300000')->set('khoanKhac.0.hinh_thuc', 'the_ngan_hang')->viewData('maQr'));

        app(DoiChieuTienVe::class)->nhan(300_000, $ma, 'FT0001');
        $man->set('khoanKhac.0.hinh_thuc', 'chuyen_khoan')->call('thuTien', 500_000)->assertHasNoErrors();
        $don = (int) DB::table('don_hang')->where('kenh', 'tai_quay')->value('id');
        $dong = DB::table('activity_log')->where('event', 'chuyen_khoan')->sole();
        $this->assertSame($don, (int) $dong->subject_id);
        $this->assertStringContainsString($ma, $dong->properties);

        $this->assertNotSame($ma, $this->gioCoHang()->call('themKhoan')->viewData('noiDungCk'), 'Giỏ sau phải có mã khác.');
    }

    public function test_chua_dat_tai_khoan_thi_bao_ro_va_van_thu_duoc_cach_khac(): void
    {
        $this->gioCoHang()->call('themKhoan')->set('khoanKhac.0.so_tien', '500000')
            ->assertSee('Chưa đặt tài khoản nhận tiền')->assertDontSee('data:image/svg', false)
            ->set('khoanKhac.0.hinh_thuc', 'the_ngan_hang')->assertDontSee('Chưa đặt tài khoản nhận tiền')
            ->call('thuTien', 500_000)->assertHasNoErrors();

        $this->assertSame(['the_ngan_hang'], DB::table('thanh_toan')->pluck('hinh_thuc')->all());
        $this->assertSame(0, $this->soNhatKy('chuyen_khoan'));
    }

    public function test_chu_doi_tai_khoan_co_nhat_ky_ca_khi_co_so_du_lieu_chua_co_dong(): void
    {
        DB::table('settings')->where('name', 'like', 'nhan_tien_%')->delete();
        app()->forgetInstance(BusinessSettings::class);
        $this->assertNull(MaQrChuyenKhoan::taiKhoan());

        $trang = Livewire::actingAs($this->chu())->test(ManageBusinessSettings::class)
            ->assertSee('Tài khoản nhận chuyển khoản')
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(0, $this->soNhatKy('doi_tai_khoan_nhan_tien'), 'Không đổi thì không ghi nhật ký.');

        $trang->fillForm(['nhan_tien_ngan_hang' => '970403'])->call('save')->assertHasFormErrors(['nhan_tien_so_tai_khoan', 'nhan_tien_chu_tai_khoan']);
        $trang->fillForm(['nhan_tien_ngan_hang' => '000000', 'nhan_tien_so_tai_khoan' => '0011 0123', 'nhan_tien_chu_tai_khoan' => 'CONG TY MAU'])
            ->call('save')->assertHasFormErrors(['nhan_tien_ngan_hang', 'nhan_tien_so_tai_khoan']);
        $trang->fillForm(['nhan_tien_ngan_hang' => '970403', 'nhan_tien_so_tai_khoan' => '0011012345678'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame(['ngan_hang' => 'Sacombank', 'so' => '0011012345678', 'chu' => 'CONG TY MAU'], MaQrChuyenKhoan::taiKhoan());
        $dong = DB::table('activity_log')->where('event', 'doi_tai_khoan_nhan_tien')->sole();
        $this->assertSame($this->chu()->id, (int) $dong->causer_id);
        $this->assertStringContainsString('0011012345678', $dong->properties);

        $trang->fillForm(['nhan_tien_ngan_hang' => null, 'nhan_tien_so_tai_khoan' => '', 'nhan_tien_chu_tai_khoan' => ''])->call('save')->assertHasNoFormErrors();
        $this->assertNull(MaQrChuyenKhoan::taiKhoan());
        $this->assertSame(2, $this->soNhatKy('doi_tai_khoan_nhan_tien'));
    }

    public function test_nguoi_khac_vao_duoc_cai_dat_van_khong_doi_duoc_tai_khoan(): void
    {
        $this->datTaiKhoan();
        $quyen = Permission::findOrCreate('View:ManageBusinessSettings', 'web');
        Role::query()->findOrFail($this->thuNgan->activeRole()?->id)->givePermissionTo($quyen);
        $nguoi = User::query()->findOrFail($this->thuNgan->id)->workAt($this->thuNgan->activeUnit());

        Livewire::actingAs($nguoi)->test(ManageBusinessSettings::class)
            ->assertDontSee('Tài khoản nhận chuyển khoản')
            ->set('data.nhan_tien_so_tai_khoan', '9999999999999')
            ->set('data.phut_nhac_don_cho', 45)
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame(45, app(BusinessSettings::class)->refresh()->phut_nhac_don_cho);
        $this->assertSame('0011012345678', app(BusinessSettings::class)->nhan_tien_so_tai_khoan);
        $this->assertSame(0, $this->soNhatKy('doi_tai_khoan_nhan_tien'));
    }
}
