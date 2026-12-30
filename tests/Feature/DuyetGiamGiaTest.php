<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\DuyetGiamGia;
use App\Modules\BanTaiQuay\Actions\PhieuThuChi;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BanTaiQuay\Filament\Pages\DuyetGiamGiaQuay;
use App\Modules\BanTaiQuay\Filament\Pages\SoQuyTienMat;
use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Nguong can quan ly duyet: giam gia o quay va phieu nop ve cong ty (chu quyet 28/12/2026).
 */
class DuyetGiamGiaTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => '8930000000017']);
        $this->datGia($this->op, 1_000_000);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($this->thuNgan);
        app(CaLamViec::class)->mo($this->thuNgan, 0);
    }

    public function test_nguong_phan_tram_hoac_so_tien_la_lon_hon_han(): void
    {
        // Mac dinh 20% hoac 500.000d.
        foreach ([[1_000_000, 200_000, false], [1_000_000, 200_001, true], [10_000_000, 500_000, false], [10_000_000, 500_001, true]] as [$hang, $giam, $vuot]) {
            $this->assertSame($vuot, BanTaiQuay::vuotNguong($hang, $giam), "{$hang}/{$giam}");
        }
        $this->ban(200_000);
        $this->assertSame(1, $this->soDon());
    }

    public function test_tren_nguong_phai_gui_duyet_va_mot_luot_duyet_chi_dung_mot_don(): void
    {
        $this->assertLoi('giam_gia', fn () => $this->ban(300_000));
        $this->assertSame([0, 5], [$this->soDon(), $this->ton('A02', $this->op)]);

        $this->assertLoi('ly_do_giam_gia', fn () => $this->gui(300_000, ''));
        $this->assertLoi('giam_gia', fn () => $this->gui(200_000));
        $id = $this->gui(300_000);
        // Bam gui lan nua: van mot yeu cau, mot dot chuong.
        $chuong = DB::table('notifications')->count();
        $this->assertGreaterThan(0, $chuong);
        $this->assertSame($id, $this->gui(300_000));
        $this->assertSame([1, $chuong], [YeuCauGiamGia::query()->count(), DB::table('notifications')->count()]);
        // Dang cho: chua thu duoc, chua tru ton.
        $this->assertLoi('giam_gia', fn () => $this->ban(300_000));
        $this->assertSame(5, $this->ton('A02', $this->op));

        $quanLy = $this->nhanVien('ql.chuoia@example.com');
        app(DuyetGiamGia::class)->duyet($quanLy, $id);
        $this->assertLoi('yeu_cau', fn () => app(DuyetGiamGia::class)->duyet($quanLy, $id, false));
        // Khac so giam hoac khac gio: luot duyet khong dung duoc.
        $this->assertLoi('giam_gia', fn () => $this->ban(300_001));
        $this->assertLoi('giam_gia', fn () => $this->ban(600_000, 2));

        $don = $this->ban(300_000);
        $this->assertSame([300_000, 'Hàng trưng bày'], [(int) $don->tien_giam_gia, $don->getAttribute('ly_do_giam_gia')]);
        $this->assertSame($quanLy->id, YeuCauGiamGia::query()->value('nguoi_duyet_id'));
        $this->assertSame(['da_dung', $don->id], [YeuCauGiamGia::query()->value('trang_thai'), (int) YeuCauGiamGia::query()->value('don_hang_id')]);
        $this->assertSame(['gui_duyet_giam_gia', 'duyet_giam_gia'], DB::table('activity_log')->where('event', 'like', '%giam_gia')->orderBy('id')->pluck('event')->all());
        $this->assertLoi('giam_gia', fn () => $this->ban(300_000));
    }

    public function test_tu_choi_tu_duyet_ngoai_pham_vi_va_chu(): void
    {
        $id = $this->gui(300_000);
        foreach ([$this->thuNgan, $this->nhanVien('ql.chuoib@example.com'), $this->nhanVien('thungan.a01@example.com')] as $nguoi) {
            try {
                app(DuyetGiamGia::class)->duyet($nguoi, $id);
                $this->fail('Phai bi chan: '.$nguoi->email);
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->actingAs($this->lamViec('ql.chuoib@example.com', 'B'));
        Livewire::test(DuyetGiamGiaQuay::class)->assertCountTableRecords(0);
        $this->actingAs($this->nhanVien('thungan.a01@example.com'))->get('admin/duyet-giam-gia')->assertForbidden();

        $this->actingAs($this->lamViec('ql.chuoia@example.com', 'A'));
        Livewire::test(DuyetGiamGiaQuay::class)->assertCountTableRecords(1)->assertSee('Hàng trưng bày')
            ->callTableAction('tuChoi', $id)->assertNotified('Đã từ chối.');
        $this->assertSame('tu_choi', YeuCauGiamGia::query()->value('trang_thai'));
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        $this->assertLoi('giam_gia', fn () => $this->ban(300_000));

        // Chu ban thi khong cho ai.
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->assertFalse(DuyetGiamGia::canDuyet($chu, 1_000_000, 900_000));
    }

    public function test_man_ban_gui_cho_va_tu_doi_khi_duoc_duyet(): void
    {
        $man = Livewire::test(BanHang::class)->call('quet', '8930000000017')
            ->set('giamGia', '300000')
            ->assertSee('Gửi quản lý duyệt')->assertDontSee('Thu tiền</', false)
            ->set('lyDoGiam', 'Hàng trưng bày')
            ->call('guiDuyet')->assertHasNoErrors()
            ->assertSee('Đang chờ quản lý duyệt')->assertSeeHtml('wire:poll.5s');

        // Tai lai trang khi dang cho: o giam gia duoc dien lai.
        Livewire::test(BanHang::class)->assertSet('giamGia', '300000')->assertSet('lyDoGiam', 'Hàng trưng bày');

        app(DuyetGiamGia::class)->duyet($this->nhanVien('ql.chuoia@example.com'), (int) YeuCauGiamGia::query()->value('id'));
        $man->call('$refresh')->assertSee('đã duyệt giảm giá')->assertDontSeeHtml('wire:poll.5s')
            ->set('tienKhachDua', '700000')->call('thuTien', 700_000)->assertHasNoErrors();
        $this->assertSame(1, $this->soDon());
    }

    public function test_dong_ca_thi_bo_yeu_cau_con_mo(): void
    {
        $this->gui(300_000);
        app(CaLamViec::class)->dong($this->thuNgan, (int) DB::table('ca_lam')->value('id'), 0);
        $this->assertSame('da_huy', YeuCauGiamGia::query()->value('trang_thai'));
    }

    public function test_phieu_nop_lon_cho_duyet_va_so_quy_hien_phieu_bi_tu_choi(): void
    {
        $this->travelTo('2026-12-28 03:00:00');
        $ca = (int) DB::table('ca_lam')->value('id');
        DB::table('ca_lam')->where('id', $ca)->update(['tien_dau_ca' => 50_000_000]);
        $this->actingAs($quanLy = $this->lamViec('ql.chuoia@example.com', 'A'));
        $lap = fn (int $tien): int => app(PhieuThuChi::class)->lap($quanLy, $ca, 'nop_ve_cong_ty', $tien, 'nộp quỹ', (string) Str::uuid());
        $trangThai = fn (int $id): string => (string) DB::table('phieu_thu_chi')->where('id', $id)->value('trang_thai');

        $this->assertSame('da_duyet', $trangThai($lap(10_000_000)));
        $cho = $lap(10_000_001);
        $this->assertSame('cho_duyet', $trangThai($cho));

        app(PhieuThuChi::class)->duyet($this->nhanVien('chu@example.com'), $cho, false);
        Livewire::test(SoQuyTienMat::class, ['donVi' => (string) $this->donVi('A02')])->assertSee('Bị từ chối bởi')->assertSee('10.000.001 ₫');

        app(BusinessSettings::class)->fill(['phieu_nop_can_duyet' => 100])->save();
        $this->assertSame('cho_duyet', $trangThai($lap(101)));
    }

    public function test_doi_muc_o_trang_cai_dat_thi_man_ban_ap_dung(): void
    {
        $this->actingAs($this->nhanVien('thungan.a01@example.com'));
        Livewire::test(ManageBusinessSettings::class)->assertForbidden();

        $this->actingAs($this->lamViec('chu@example.com', 'DN'));
        foreach ([['discount_approval_percent' => 101], ['discount_approval_percent' => -1], ['giam_gia_can_duyet' => '-1']] as $sai) {
            Livewire::test(ManageBusinessSettings::class)->fillForm($sai)->call('save')->assertHasFormErrors(array_keys($sai));
        }
        Livewire::test(ManageBusinessSettings::class)
            ->assertSee('phải chờ quản lý duyệt')
            ->fillForm(['discount_approval_percent' => 50, 'giam_gia_can_duyet' => '1.200.000', 'phieu_nop_can_duyet' => '2.000.000'])
            ->call('save')->assertHasNoFormErrors();
        $caiDat = app(BusinessSettings::class)->refresh();
        $this->assertSame([50, 1_200_000, 2_000_000], [$caiDat->discount_approval_percent, $caiDat->giam_gia_can_duyet, $caiDat->phieu_nop_can_duyet]);

        // 30% = 300.000d: truoc phai duyet, gio thu duoc ngay.
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        $this->ban(300_000);
        $this->assertSame(1, $this->soDon());
        $this->assertLoi('giam_gia', fn () => $this->ban(500_001));
    }

    private function ban(int $giam, int $so = 1): DonHang
    {
        $phaiTra = 1_000_000 * $so - $giam;

        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => $so], 'tong_da_xem' => $phaiTra, 'giam_gia' => (string) $giam, 'ly_do_giam_gia' => 'Hàng trưng bày',
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $phaiTra]], 'nguoi_ban_id' => $this->thuNgan->id,
        ]);
    }

    private function gui(int $giam, string $lyDo = 'Hàng trưng bày'): int
    {
        return app(DuyetGiamGia::class)->gui($this->thuNgan, [$this->op => 1], (string) $giam, 'tien', $lyDo);
    }

    private function soDon(): int
    {
        return DB::table('don_hang')->where('kenh', 'tai_quay')->count();
    }

    private function assertLoi(string $o, \Closure $viec): void
    {
        try {
            $viec();
            $this->fail("Phai co loi o {$o}.");
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($o, $loi->errors(), $loi->getMessage());
        }
    }
}
