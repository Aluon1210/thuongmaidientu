<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Actions\LapHoaDon;
use App\Modules\HoaDonVanHanh\Filament\Pages\HoaDonChuaGui;
use App\Modules\HoaDonVanHanh\Jobs\GuiHoaDon;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDon;
use App\Modules\HoaDonVanHanh\Support\KetQuaHoaDon;
use App\Modules\HoaDonVanHanh\Support\YeuCauHoaDon;
use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hoa don dien tu tu lap khi don hoan thanh (the HD-02). Hang doi trong kiem thu la sync.
 */
class HoaDonDienTuTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    /** Duong truyen dem so hoa don da phat hanh va hong duoc. */
    private DuongTruyenHoaDon $duongTruyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => '10']);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $this->withSession([SetActiveOrgUnit::SESSION_KEY => $this->donVi('A02')]);

        $this->duongTruyen = new class implements DuongTruyenHoaDon
        {
            public bool $hong = false;

            /** @var list<YeuCauHoaDon> */
            public array $daPhat = [];

            public function gui(YeuCauHoaDon $yeuCau): KetQuaHoaDon
            {
                if ($this->hong) {
                    throw new RuntimeException('Mất mạng.');
                }
                $this->daPhat[] = $yeuCau;

                return KetQuaHoaDon::thanhCong('GL'.count($this->daPhat), 'TC'.count($this->daPhat));
            }

            public function tra(string $maDon): ?KetQuaHoaDon
            {
                return null;
            }

            public function thayThe(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon
            {
                return $this->gui($yeuCau);
            }

            public function dieuChinh(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon
            {
                return $this->gui($yeuCau);
            }
        };
        $this->app->instance(DuongTruyenHoaDon::class, $this->duongTruyen);
    }

    /** @param array<string, string> $nguoiMua */
    private function ban(array $nguoiMua = [], int $soLuong = 1): DonHang
    {
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');

        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => $soLuong],
            'tong_da_xem' => $gia * $soLuong,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $gia * $soLuong]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'nguoi_mua' => $nguoiMua,
        ]);
    }

    private function hoaDon(DonHang $don): HoaDonDienTu
    {
        return HoaDonDienTu::query()->where('don_hang_id', $don->id)->sole();
    }

    public function test_ban_xong_thi_gui_kem_thong_tin_nguoi_mua(): void
    {
        $don = $this->ban(['ten' => ' Công ty A ', 'ma_so_thue' => '0101234567-001', 'email' => 'kt@example.com']);

        $hoaDon = $this->hoaDon($don);
        $this->assertSame(['da_gui', 'GL1', 'TC1', 1], [$hoaDon->trang_thai, $hoaDon->so_hoa_don, $hoaDon->ma_tra_cuu, $hoaDon->so_lan_gui]);
        $gui = $this->duongTruyen->daPhat[0];
        $this->assertSame([$don->ma(), 'Công ty A', '0101234567-001', null, 'kt@example.com'],
            [$gui->maDon, $gui->nguoiMua->ten, $gui->nguoiMua->maSoThue, $gui->nguoiMua->diaChi, $gui->nguoiMua->email]);

        $this->get(route('hoa-don.in', ['ma' => $don->ma()]))->assertSeeInOrder(['Hóa đơn điện tử số GL1', 'TC1']);
    }

    public function test_duong_truyen_hong_van_ban_duoc_roi_gui_lai_ba_lan_chi_ra_mot_hoa_don(): void
    {
        $this->duongTruyen->hong = true;
        $don = $this->ban();

        $this->assertSame('hoan_thanh', $don->trang_thai);
        $this->assertSame(['loi', 'Mất mạng.', null], [$this->hoaDon($don)->trang_thai, $this->hoaDon($don)->loi, $this->hoaDon($don)->ma_tra_cuu]);
        $this->get(route('hoa-don.in', ['ma' => $don->ma()]))->assertSee('Hóa đơn điện tử đang gửi')->assertDontSee('Mã tra cứu');

        $this->duongTruyen->hong = false;
        $this->artisan('hoa-don:gui-sot')->assertSuccessful();
        app(LapHoaDon::class)->gui($this->hoaDon($don)->id);
        app(LapHoaDon::class)->gui($this->hoaDon($don)->id);
        DonHoanThanh::dispatch($don->id);

        $this->assertCount(1, $this->duongTruyen->daPhat);
        $this->assertSame(1, HoaDonDienTu::query()->count());
        $this->assertSame(['da_gui', 'GL1', 2], [$this->hoaDon($don)->trang_thai, $this->hoaDon($don)->so_hoa_don, $this->hoaDon($don)->so_lan_gui]);
    }

    public function test_hang_doi_hong_thi_don_van_xong_va_hoa_don_cho_gui(): void
    {
        Queue::shouldReceive('connection')->andThrow(new RuntimeException('redis hong'));

        $don = $this->ban();

        $this->assertSame('cho_gui', $this->hoaDon($don)->trang_thai);
    }

    public function test_chi_dua_vao_hang_doi_sau_khi_giao_dich_xong(): void
    {
        Queue::fake();

        DB::transaction(function (): void {
            $this->ban();
            Queue::assertNothingPushed();
        });

        Queue::assertPushed(GuiHoaDon::class, 1);
    }

    public function test_hai_muc_thue_ghi_du_hai_muc(): void
    {
        $don = $this->ban();
        DB::table('chi_tiet_don_hang')->insert((array) DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->first(['don_hang_id', 'bien_the_id', 'ten_hang', 'so_luong', 'don_gia', 'gia_von']) + ['thue_suat' => '8']);
        $this->hoaDon($don)->forceFill(['trang_thai' => 'cho_gui'])->save();

        app(LapHoaDon::class)->gui($this->hoaDon($don)->id);

        $this->assertSame(['10', '8'], array_column($this->duongTruyen->daPhat[1]->dong, 'thueSuat'));
    }

    public function test_don_tra_khong_lap_hoa_don_va_don_huy_van_giu_hoa_don(): void
    {
        $don = $this->ban();
        $tra = DB::table('don_hang')->insertGetId([
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $don->don_vi_id, 'don_goc_id' => $don->id,
            'tien_hang' => -1, 'tong_tien' => -1,
        ]);
        DonHoanThanh::dispatch($tra);
        $huy = $this->ban();
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $huy->id, 'Khách đổi ý');

        // Don tra viet tay khong co hoa don rieng; huy don ra dong dieu chinh (HD-03).
        $this->assertSame([$don->id, $huy->id], HoaDonDienTu::query()->where('loai', 'goc')->orderBy('id')->pluck('don_hang_id')->all());
    }

    public function test_nguoi_mua_sai_dang_thi_khong_thu_tien(): void
    {
        foreach ([['ma_so_thue' => '123'], ['email' => 'sai'], ['ten' => str_repeat('a', 256)]] as $sai) {
            try {
                $this->ban($sai);
                $this->fail('Phải từ chối.');
            } catch (ValidationException $loi) {
                $this->assertArrayHasKey('nguoi_mua.'.array_key_first($sai), $loi->errors());
            }
        }

        $this->assertSame(0, DB::table('don_hang')->count());
        $this->assertSame(0, HoaDonDienTu::query()->count());
    }

    public function test_o_nguoi_mua_o_hop_thu_tien(): void
    {
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');

        Livewire::test(BanHang::class)
            ->call('chon', $this->op)
            ->assertSee('Người mua lấy hóa đơn')
            ->set('tienKhachDua', (string) $gia)
            ->set('nguoiMua.ma_so_thue', '1')
            ->call('thuTien', $gia)
            ->assertHasErrors('nguoi_mua.ma_so_thue')
            ->set('nguoiMua.ma_so_thue', '0101234567')
            ->call('thuTien', $gia)
            ->assertHasNoErrors()
            ->assertSet('nguoiMua', []);

        $this->assertSame('0101234567', HoaDonDienTu::query()->sole()->ma_so_thue);
    }

    public function test_danh_sach_theo_quyen_va_pham_vi_va_gui_lai(): void
    {
        $this->duongTruyen->hong = true;
        $hoaDon = $this->hoaDon($this->ban());
        $this->duongTruyen->hong = false;

        $this->actingAs($this->lamViec('thungan.a01@example.com', 'A01'));
        $this->assertFalse(HoaDonChuaGui::canAccess());

        $this->actingAs($this->lamViec('ql.chuoib@example.com', 'B'));
        $this->assertTrue(HoaDonChuaGui::canAccess());
        Livewire::test(HoaDonChuaGui::class)->assertOk()->assertCanNotSeeTableRecords([$hoaDon]);

        $this->actingAs($this->nhanVien('ketoan@example.com')->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()));
        Livewire::test(HoaDonChuaGui::class)
            ->assertCanSeeTableRecords([$hoaDon])
            ->callTableAction('guiLai', $hoaDon)
            ->assertCanNotSeeTableRecords([$hoaDon]);

        $this->assertSame('da_gui', $hoaDon->refresh()->trang_thai);
    }

    /** @param array<string, string> $nguoiMua */
    private function hoaDonBiLoi(array $nguoiMua = []): HoaDonDienTu
    {
        $this->duongTruyen->hong = true;
        $hoaDon = $this->hoaDon($this->ban($nguoiMua));
        $this->duongTruyen->hong = false;

        return $hoaDon;
    }

    private function keToan(): User
    {
        $keToan = $this->nhanVien('ketoan@example.com')->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
        $this->actingAs($keToan);

        return $keToan;
    }

    public function test_sua_nguoi_mua_roi_gui_lai_ra_dung_mot_hoa_don_va_co_nhat_ky(): void
    {
        $hoaDon = $this->hoaDonBiLoi(['ten' => 'Sai', 'ma_so_thue' => '0101234567']);
        $keToan = $this->keToan();

        Livewire::test(HoaDonChuaGui::class)
            ->assertTableActionVisible('suaNguoiMua', $hoaDon)
            ->callTableAction('suaNguoiMua', $hoaDon, ['ten' => ' Đúng ', 'ma_so_thue' => '123'])
            ->assertHasTableActionErrors(['ma_so_thue'])
            ->setTableActionData(['ma_so_thue' => '0309999999', 'email' => 'kt@example.com'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();
        app(LapHoaDon::class)->gui($hoaDon->id);

        $this->assertCount(1, $this->duongTruyen->daPhat);
        $this->assertSame(['Đúng', '0309999999', 'kt@example.com'], [
            $this->duongTruyen->daPhat[0]->nguoiMua->ten,
            $this->duongTruyen->daPhat[0]->nguoiMua->maSoThue,
            $this->duongTruyen->daPhat[0]->nguoiMua->email,
        ]);
        $this->assertSame('da_gui', $hoaDon->refresh()->trang_thai);
        $nhatKy = DB::table('activity_log')->where('event', 'sua_nguoi_mua')->sole();
        $this->assertSame([$keToan->id, $hoaDon->id], [(int) $nhatKy->causer_id, (int) $nhatKy->subject_id]);
        $this->assertStringContainsString('0101234567', (string) $nhatKy->properties);
    }

    public function test_sua_nguoi_mua_bi_tu_choi_khi_thieu_quyen_ngoai_pham_vi_hoac_da_phat_hanh(): void
    {
        $hoaDon = $this->hoaDonBiLoi();
        $sua = fn (User $nguoi) => app(LapHoaDon::class)->suaNguoiMua($nguoi, $hoaDon->id, ['ten' => 'Khác']);

        foreach (['thungan.a01@example.com' => 'A01', 'ql.chuoib@example.com' => 'B'] as $email => $donVi) {
            try {
                $sua($this->lamViec($email, $donVi));
                $this->fail('Phải từ chối.');
            } catch (AuthorizationException) {
            }
        }

        $keToan = $this->keToan();
        app(LapHoaDon::class)->gui($hoaDon->id);
        try {
            $sua($keToan);
            $this->fail('Phải từ chối.');
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey('hoa_don', $loi->errors());
        }

        $this->assertNull($hoaDon->refresh()->ten_nguoi_mua);
        $this->assertCount(1, $this->duongTruyen->daPhat);
    }
}
