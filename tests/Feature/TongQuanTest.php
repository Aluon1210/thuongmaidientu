<?php

namespace Tests\Feature;

use App\Filament\Pages\PhieuChoDuyet;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Models\BienThe;
use App\Models\TonKho;
use App\Modules\BaoCao\Filament\Pages\TongQuan;
use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\BaoCao\Filament\Widgets\DoanhThuTheoChuoi;
use App\Modules\BaoCao\Filament\Widgets\DoanhThuTheoNgay;
use App\Modules\BaoCao\Filament\Widgets\HangBanChay;
use App\Modules\BaoCao\Filament\Widgets\HangSapHet;
use App\Modules\BaoCao\Filament\Widgets\SoLieuTongQuan;
use App\Modules\BaoCao\Filament\Widgets\SoSanhCuaHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Bang tong quan. Du lieu mau: chuoi A co A01, A02 (Ha Noi), A11; chuoi B co B01, B02 (Ha Noi).
 */
class TongQuanTest extends TestCase
{
    use RefreshDatabase, TaoPhieuNhapHang;

    private const THANH_PHAN = [SoLieuTongQuan::class, DoanhThuTheoNgay::class, DoanhThuTheoChuoi::class, HangBanChay::class, HangSapHet::class];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->travelTo('2026-12-23 05:00:00');
    }

    public function test_doanh_thu_lai_gop_so_don_da_tru_hang_tra_va_theo_gio_viet_nam(): void
    {
        $may = $this->bienThe('May');
        // The BC-06: ban 1.100.000d (thue 10%) gia von 700.000d thi lai gop 300.000d.
        $goc = $this->don('A01', 1_100_000, '2026-12-10 03:00:00', [[$may, 2, 350_000, 550_000]]);
        // Tra nua don tren: giam dung phan no.
        $this->don('A01', -550_000, '2026-12-11 03:00:00', [[$may, -1, 350_000, 550_000]], donGoc: $goc);
        // 30/11 23:30 gio Viet Nam: thang truoc. 30/11 17:00 UTC la 0 gio 01/12: thang nay.
        $this->don('A01', 2_200_000, '2026-11-30 16:30:00', [[$may, 4, 350_000, 550_000]]);
        $this->don('A01', 90_000_000, null, [[$may, 1, 1]], trangThai: 'dang_giao');
        $this->lamViec('ql.a01@example.com', 'A01');

        $this->assertSoLieu(['Doanh thu' => '550.000 ₫', 'Lãi gộp' => '150.000 ₫', 'Đơn bán' => '1']);
        $this->assertSoLieu(['Doanh thu' => '2.200.000 ₫', 'Lãi gộp' => '600.000 ₫', 'Đơn bán' => '1'], ['ky' => 'thang-truoc']);
        $this->assertSoLieu(['Doanh thu' => '-550.000 ₫', 'Đơn bán' => '0'], ['ky' => 'khac', 'tu' => '2026-12-11', 'den' => '2026-12-11']);

        // Cung ky, cung pham vi thi bang xep hang cua hang.
        Livewire::test(XepHangCuaHang::class)->assertTableColumnStateSet('doanh_thu', 550_000, $this->unit('A01'));
    }

    /** BC-06: giam gia chia theo ty le tung dong; ma KCT khong tru thue. */
    public function test_lai_gop_tru_thue_tung_dong_gom_giam_gia_va_ma_khong_chiu_thue(): void
    {
        $a = $this->bienThe('A');
        $b = $this->bienThe('B');
        $don = DB::table('don_hang')->insertGetId([
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->unit('A01')->id,
            'tien_hang' => 320_000, 'tien_giam_gia' => 32_000, 'tien_tru_diem' => 0,
            'tong_tien' => 288_000, 'hoan_thanh_luc' => '2026-12-10 03:00:00',
        ]);
        DB::table('chi_tiet_don_hang')->insert([
            ['don_hang_id' => $don, 'bien_the_id' => $a, 'ten_hang' => 'A', 'so_luong' => 1, 'don_gia' => 220_000, 'gia_von' => 100_000, 'thue_suat' => '10'],
            ['don_hang_id' => $don, 'bien_the_id' => $b, 'ten_hang' => 'B', 'so_luong' => 1, 'don_gia' => 100_000, 'gia_von' => 60_000, 'thue_suat' => 'KCT'],
        ]);
        $this->lamViec('ql.a01@example.com', 'A01');

        // Dong A: (220.000 - 32.000*220.000/320.000) / 1,1 = 180.000. Dong B (KCT): 100.000 - 32.000*100.000/320.000 = 90.000.
        $this->assertSoLieu(['Doanh thu' => '288.000 ₫', 'Lãi gộp' => '110.000 ₫']);
    }

    /** BC-04: % so ky lien truoc cung do dai (khong theo thang lich), khong chia cho 0. */
    public function test_phan_tram_so_ky_truoc_tren_o_doanh_thu(): void
    {
        $may = $this->bienThe('May');
        // Dong ho dang o 23/12: thang nay chan o het hom nay (24/12 0h VN), 23 ngay ke tu 1/12.
        // Ky lien truoc cung 23 ngay do la tu 8/11 den 1/12 gio VN.
        $this->don('A01', 4_000_000, '2026-11-20 03:00:00', [[$may, 1, 1, 4_000_000]]);
        $this->don('A01', 1_000_000, '2026-12-10 03:00:00', [[$may, 1, 1, 1_000_000]]);
        $this->lamViec('ql.a01@example.com', 'A01');

        // (1.000.000 - 4.000.000) / 4.000.000 * 100 = -75%.
        $this->assertStringContainsString('-75% so kỳ trước', $this->moTaODoanhThu());

        // Ky truoc (thang 10, chua co don nao) bang 0: khong hien %, khong loi chia cho 0.
        $this->assertStringNotContainsString('so kỳ trước', $this->moTaODoanhThu(['ky' => 'thang-truoc']));
    }

    /** BC-04: dong 23:59 va 00:01 gio VN nam o hai ngay khac nhau (cung ngay UTC); tong cac cot bang o Doanh thu. */
    public function test_bieu_do_theo_ngay_dung_ranh_gioi_gio_viet_nam_va_tong_khop_doanh_thu(): void
    {
        $may = $this->bienThe('May');
        $this->don('A01', 100_000, '2026-12-10 16:59:00', [[$may, 1, 1, 100_000]]);
        $this->don('A01', 200_000, '2026-12-10 17:01:00', [[$may, 1, 1, 200_000]]);
        $this->lamViec('ql.a01@example.com', 'A01');

        $trang = Livewire::test(DoanhThuTheoNgay::class)->assertOk();
        $du = (fn (): array => $this->getData())->call($trang->instance());
        $i10 = array_search('10/12', $du['labels'], true);
        $i11 = array_search('11/12', $du['labels'], true);

        $this->assertNotFalse($i10);
        $this->assertNotFalse($i11);
        $this->assertSame(100_000, $du['datasets'][0]['data'][$i10]);
        $this->assertSame(200_000, $du['datasets'][0]['data'][$i11]);
        $this->assertSame(300_000, array_sum($du['datasets'][0]['data']));
        $this->assertSoLieu(['Doanh thu' => '300.000 ₫']);
    }

    /** BC-04: dang o giua thang (dong ho 23/12) thi khong ve cot cho 24..31/12, khong so voi ky du ngay. */
    public function test_bieu_do_chan_dung_o_het_hom_nay_khi_dang_giua_thang(): void
    {
        $may = $this->bienThe('May');
        $this->don('A01', 1_000_000, '2026-12-20 03:00:00', [[$may, 1, 1, 1_000_000]]);
        $this->lamViec('ql.a01@example.com', 'A01');

        $trang = Livewire::test(DoanhThuTheoNgay::class)->assertOk();
        $du = (fn (): array => $this->getData())->call($trang->instance());

        $this->assertCount(23, $du['labels']);
        $this->assertSame('23/12', end($du['labels']));
        $this->assertSame(1_000_000, array_sum($du['datasets'][0]['data']));
    }

    /** BC-04: ky "khac" de trong ngay dau khong ve hang nghin cot rong; bat dau tu ngay co don dau tien. */
    public function test_ky_khac_de_trong_ngay_dau_chi_ve_tu_ngay_co_don_dau_tien(): void
    {
        $may = $this->bienThe('May');
        $this->don('A01', 1_000_000, '2026-12-05 03:00:00', [[$may, 1, 1, 1_000_000]]);
        $this->don('A01', 2_000_000, '2026-12-15 03:00:00', [[$may, 1, 1, 2_000_000]]);
        $this->lamViec('ql.a01@example.com', 'A01');

        $trang = Livewire::test(DoanhThuTheoNgay::class, ['pageFilters' => ['ky' => 'khac', 'den' => '2026-12-20']])->assertOk();
        $du = (fn (): array => $this->getData())->call($trang->instance());

        // Khong de trong ve tu nam 2000: chi vai chuc cot, bat dau dung ngay co don dau tien (5/12).
        $this->assertLessThan(20, count($du['labels']));
        $this->assertSame('05/12', $du['labels'][0]);
        $this->assertSame(3_000_000, array_sum($du['datasets'][0]['data']));
        $this->assertSoLieu(['Doanh thu' => '3.000.000 ₫'], ['ky' => 'khac', 'den' => '2026-12-20']);
    }

    /** @param  array<string, mixed>  $loc */
    private function moTaODoanhThu(array $loc = []): string
    {
        $trang = Livewire::test(SoLieuTongQuan::class, ['pageFilters' => $loc])->assertOk();
        $stats = (fn (): array => $this->getStats())->call($trang->instance());
        /** @var Stat $doanhThu */
        $doanhThu = collect($stats)->sole(fn (Stat $s): bool => $s->getLabel() === 'Doanh thu');

        return (string) $doanhThu->getDescription();
    }

    /** @return array<string, array{string, string, string}> */
    public static function phamVi(): array
    {
        return [
            'quan ly cua hang' => ['ql.a01@example.com', 'A01', '1.000 ₫'],
            'quan ly vung' => ['ql.mienbac@example.com', 'A-MB', '11.000 ₫'],
            'quan ly chuoi' => ['ql.chuoia@example.com', 'A', '111.000 ₫'],
            'quan ly tinh' => ['ql.hanoi@example.com', 'T-HN', '10.011.000 ₫'],
            'ke toan' => ['ketoan@example.com', 'DN', '11.111.000 ₫'],
            'chu' => ['chu@example.com', 'DN', '11.111.000 ₫'],
        ];
    }

    #[DataProvider('phamVi')]
    public function test_moi_nguoi_chi_thay_so_trong_pham_vi_cua_minh(string $email, string $ma, string $doanhThu): void
    {
        $this->banMoiCuaHang();
        $this->lamViec($email, $ma);

        $this->assertSoLieu(['Doanh thu' => $doanhThu]);
    }

    public function test_loc_don_vi_khong_vuot_pham_vi(): void
    {
        $this->banMoiCuaHang();
        $may = $this->bienThe('Het');
        $this->ton('B01', $may, 0, 5);

        $this->lamViec('ql.a01@example.com', 'A01');
        foreach ([$this->unit('B01')->id, 'abc', ['x'], 999999] as $chon) {
            $this->assertSoLieu(['Doanh thu' => '0 ₫', 'Đơn bán' => '0'], ['don_vi_id' => $chon]);
            Livewire::test(HangSapHet::class, ['pageFilters' => ['don_vi_id' => $chon]])->assertCountTableRecords(0);
            Livewire::test(HangBanChay::class, ['pageFilters' => ['don_vi_id' => $chon]])->assertCountTableRecords(0);
        }
        // Chon cap tren cua minh thi van chi ra so cua minh.
        $this->assertSoLieu(['Doanh thu' => '1.000 ₫'], ['don_vi_id' => $this->unit('A')->id]);

        $this->lamViec('chu@example.com', 'DN');
        $this->assertSoLieu(['Doanh thu' => '10.011.000 ₫'], ['don_vi_id' => $this->unit('T-HN')->id]);
    }

    public function test_don_cho_ton_kho_va_hang_sap_het_la_hien_tai(): void
    {
        $sap = $this->bienThe('Sap');
        $het = $this->bienThe('Het');
        $du = $this->bienThe('Du');
        $ngung = $this->bienThe('Ngung', dangBan: false);
        $tonSap = $this->ton('A01', $sap, 2, 3, 100_000);
        $tonHet = $this->ton('A01', $het, 0, 0, 100_000);
        $tonDu = $this->ton('A01', $du, 4, 3, 50_000);
        $tonNgung = $this->ton('A01', $ngung, 0, 3);
        $tonNoiKhac = $this->ton('A02', $sap, 0, 3);
        $this->don('A01', 5, null, trangThai: 'cho_xac_nhan', kenh: 'truc_tuyen');
        $this->don('A01', 5, null, trangThai: 'cho_xac_nhan', kenh: 'truc_tuyen');
        $this->don('A01', 5, null, trangThai: 'dang_giao', kenh: 'truc_tuyen');
        $this->don('A02', 5, null, trangThai: 'cho_xac_nhan', kenh: 'truc_tuyen');
        $this->lamViec('ql.a01@example.com', 'A01');

        // Doi ky khong doi cac so hien tai.
        foreach (['thang-nay', 'thang-truoc'] as $ky) {
            $this->assertSoLieu(['Đơn chờ xác nhận' => '2', 'Đơn đang giao' => '1', 'Giá trị tồn kho' => '400.000 ₫'], ['ky' => $ky])
                ->assertSee('/admin/don-hang?tab=cho');
        }

        Livewire::test(HangSapHet::class)
            ->assertCanSeeTableRecords([$tonHet, $tonSap], inOrder: true)
            ->assertCanNotSeeTableRecords([$tonDu, $tonNgung, $tonNoiKhac])
            ->assertTableColumnStateSet('tinh_trang', 'Hết hàng', $tonHet)
            ->assertTableColumnStateSet('tinh_trang', 'Sắp hết', $tonSap)
            ->assertSee('2 / 3');
    }

    public function test_doi_bo_loc_thi_danh_sach_sap_het_ve_trang_dau(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $this->ton('A01', $this->bienThe('H'.$i), 0, 0);
        }
        $this->lamViec('ql.a01@example.com', 'A01');

        $bang = Livewire::test(HangSapHet::class)->call('gotoPage', 2);
        $this->assertCount(1, $bang->instance()->getTableRecords());

        $bang->instance()->updatedPageFilters();
        $bang->instance()->flushCachedTableRecords();
        $this->assertCount(10, $bang->instance()->getTableRecords());
    }

    public function test_ban_chay_xep_theo_so_luong_da_tru_hang_tra_va_toi_da_10(): void
    {
        $nhieu = $this->bienThe('Nhieu');
        $tra = $this->bienThe('Tra');
        $traHet = $this->bienThe('TraHet');
        $goc = $this->don('A01', 1, '2026-12-10 03:00:00', [[$nhieu, 6, 1], [$tra, 8, 1], [$traHet, 2, 1]]);
        $this->don('A01', -1, '2026-12-11 03:00:00', [[$tra, -3, 1], [$traHet, -2, 1]], donGoc: $goc);
        $this->lamViec('ql.a01@example.com', 'A01');

        Livewire::test(HangBanChay::class)
            ->assertCanSeeTableRecords(BienThe::query()->whereKey([$nhieu, $tra])->get(), inOrder: true)
            ->assertCountTableRecords(2)
            ->assertTableColumnStateSet('da_ban', 5, $tra)
            ->assertTableColumnStateSet('tien_hang', 500_000, $tra);

        for ($i = 0; $i < 12; $i++) {
            $this->don('A01', 1, '2026-12-12 03:00:00', [[$this->bienThe('H'.$i), 10, 1]]);
        }
        $this->assertCount(10, Livewire::test(HangBanChay::class)->instance()->getTableRecords());
    }

    /** BC-12: tuan bat dau 0 gio thu Hai gio Viet Nam (dong ho: thu Tu 23/12, tuan nay tu 21/12). */
    public function test_ky_tuan_dung_ranh_gioi_thu_hai_va_tru_hang_tra(): void
    {
        $may = $this->bienThe('May');
        // 23:59 Chu nhat 20/12 va 00:01 thu Hai 21/12 gio VN.
        $this->don('A01', 100_000, '2026-12-20 16:59:00', [[$may, 1, 0, 100_000]]);
        $goc = $this->don('A01', 500_000, '2026-12-20 17:01:00', [[$may, 5, 0, 100_000]]);
        $this->don('A01', -200_000, '2026-12-22 03:00:00', [[$may, -2, 0, 100_000]], donGoc: $goc);
        // Thu Hai 14/12 00:00 la dau tuan truoc; 13/12 23:59 thi truoc nua.
        $this->don('A01', 700_000, '2026-12-13 17:00:00', [[$may, 7, 0, 100_000]]);
        $this->don('A01', 900_000, '2026-12-13 16:59:00', [[$may, 9, 0, 100_000]]);
        $this->don('A02', 4_000_000, '2026-12-22 03:00:00', [[$may, 40, 0, 100_000]]);
        $this->lamViec('ql.a01@example.com', 'A01');

        foreach (['tuan-nay' => [3, '300.000 ₫'], 'tuan-truoc' => [8, '800.000 ₫']] as $ky => [$daBan, $doanhThu]) {
            $this->assertSoLieu(['Doanh thu' => $doanhThu, 'Đơn bán' => $ky === 'tuan-nay' ? '1' : '2'], ['ky' => $ky]);
            Livewire::test(HangBanChay::class, ['pageFilters' => ['ky' => $ky]])
                ->assertCountTableRecords(1)
                ->assertTableColumnStateSet('da_ban', $daBan, BienThe::query()->findOrFail($may));
        }
    }

    /** BC-12: o ton kho ghi ca gia von va gia ban hien tai, chi trong pham vi nguoi xem. */
    public function test_gia_tri_ton_theo_gia_von_va_gia_ban(): void
    {
        $may = $this->bienThe('May');
        DB::table('bien_the')->where('id', $may)->update(['gia_ban' => 1_000_000]);
        $this->ton('A01', $may, 3, 0, 700_000);
        $this->ton('A02', $may, 50, 0, 700_000);
        $this->lamViec('ql.a01@example.com', 'A01');

        foreach ([[], ['ky' => 'tuan-truoc']] as $loc) {
            $this->assertSoLieu(['Giá trị tồn kho' => '2.100.000 ₫'], $loc)->assertSee('Theo giá bán: 3.000.000 ₫');
        }
        // Loc sang cua hang khac thi khong ra so nao.
        $this->assertSoLieu(['Giá trị tồn kho' => '0 ₫'], ['don_vi_id' => $this->unit('A02')->id])->assertSee('Theo giá bán: 0 ₫');
    }

    public function test_doanh_thu_theo_chuoi(): void
    {
        $this->banMoiCuaHang();
        $a = $this->unit('A');
        $b = $this->unit('B');

        $this->lamViec('chu@example.com', 'DN');
        Livewire::test(DoanhThuTheoChuoi::class)
            ->assertCanSeeTableRecords([$b, $a], inOrder: true)
            ->assertTableColumnStateSet('doanh_thu', 11_000_000, $b)
            ->assertTableColumnStateSet('doanh_thu', 111_000, $a)
            ->assertTableColumnStateSet('so_don', 3, $a);
        // Chuoi chua ban duoc van co dong 0; chuoi o Lao thuoc nuoc khac nen khong vao bang.
        Livewire::test(DoanhThuTheoChuoi::class, ['pageFilters' => ['ky' => 'thang-truoc']])
            ->assertCountTableRecords(2)
            ->assertTableColumnStateSet('doanh_thu', 0, $a);
        // Loc theo vung: chi chuoi cua vung do, chi tien cua vung do.
        Livewire::test(DoanhThuTheoChuoi::class, ['pageFilters' => ['don_vi_id' => $this->unit('A-MB')->id]])
            ->assertCanNotSeeTableRecords([$b])
            ->assertTableColumnStateSet('doanh_thu', 11_000, $a);

        // Quan ly chuoi khong co bang so sanh chuoi; bo quyen xu ly don (bang nhu Ke toan) thi chi thay chuoi minh.
        $this->lamViec('ql.chuoia@example.com', 'A');
        Livewire::test(DoanhThuTheoChuoi::class)->assertForbidden();
        $this->duBang('ql.chuoia@example.com', 'A');
        Livewire::test(DoanhThuTheoChuoi::class)->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);

        $this->lamViec('ql.a01@example.com', 'A01');
        $this->assertFalse(DoanhThuTheoChuoi::canView());
        $this->assertTrue(HangBanChay::canView());
    }

    /** Quan ly tu hai cua hang tro len so sanh duoc cac cua hang; quan ly mot cua hang, chu, ke toan thi khong. */
    public function test_quan_ly_khu_vuc_so_sanh_cua_hang(): void
    {
        $this->banMoiCuaHang();
        $may = $this->bienThe('May');
        // A01: them mot don thang nay va mot don ky truoc (11/2) de co % va trung binh moi don.
        $this->don('A01', 3_000, '2026-12-13 03:00:00', [[$may, 1, 0]]);
        $this->don('A01', 2_000, '2026-11-20 03:00:00', [[$may, 1, 0]]);
        $this->don('A02', 5, null, trangThai: 'cho_xac_nhan', kenh: 'truc_tuyen');
        $a01 = $this->unit('A01');
        $a02 = $this->unit('A02');

        $this->lamViec('ql.mienbac@example.com', 'A-MB');
        $this->assertTrue(SoSanhCuaHang::canView());
        Livewire::test(SoSanhCuaHang::class)
            ->assertCanSeeTableRecords([$a02, $a01], inOrder: true)
            ->assertCanNotSeeTableRecords([$this->unit('A11'), $this->unit('B01')])
            ->assertTableColumnStateSet('doanh_thu', 4_000, $a01)
            ->assertTableColumnStateSet('so_don', 2, $a01)
            ->assertTableColumnStateSet('moi_don', '2.000 ₫', $a01)
            ->assertTableColumnStateSet('so_ky_truoc', 100, $a01)
            ->assertTableColumnStateSet('so_ky_truoc', null, $a02)
            ->assertTableColumnStateSet('don_cho', 1, $a02);
        // Loc mot cua hang thi chi con cua hang do.
        Livewire::test(SoSanhCuaHang::class, ['pageFilters' => ['don_vi_id' => $a01->id]])->assertCanSeeTableRecords([$a01])->assertCountTableRecords(1);

        // Tinh va chuoi cung la khu vuc.
        $this->lamViec('ql.hanoi@example.com', 'T-HN');
        Livewire::test(SoSanhCuaHang::class)->assertCountTableRecords(3)->assertCanNotSeeTableRecords([$this->unit('A11'), $this->unit('B01')]);
        $this->lamViec('ql.chuoia@example.com', 'A');
        $this->assertFalse(HangBanChay::canView());

        foreach ([['ql.a01@example.com', 'A01'], ['chu@example.com', 'DN'], ['ketoan@example.com', 'DN'], ['thukho.a01@example.com', 'A01']] as [$email, $ma]) {
            $this->lamViec($email, $ma);
            $this->assertFalse(SoSanhCuaHang::canView(), $email);
            Livewire::test(SoSanhCuaHang::class)->assertForbidden();
        }
    }

    /** Quan ly khu vuc thay hang con o noi khac trong khu vuc va mo phieu chuyen kho dien san; quan ly cua hang thi khong. */
    public function test_hang_sap_het_cua_khu_vuc_co_noi_khac_con_va_nut_chuyen(): void
    {
        $may = $this->bienThe('May');
        $tonA01 = $this->ton('A01', $may, 1, 5);
        $this->ton('A02', $may, 7, 0);
        // A11 nam ngoai Mien Bac: khong tinh.
        $this->ton('A11', $may, 100, 0);

        $this->lamViec('ql.mienbac@example.com', 'A-MB');
        Livewire::test(HangSapHet::class)
            ->assertTableColumnVisible('noi_khac_con')
            ->assertTableColumnStateSet('noi_khac_con', 7, $tonA01)
            ->assertTableActionVisible('chuyen', $tonA01)
            ->assertSeeHtml(e(PhieuChuyenKhoResource::getUrl('create', ['den' => $this->unit('A01')->id, 'hang' => $may, 'so' => 4])));

        $this->lamViec('ql.a01@example.com', 'A01');
        Livewire::test(HangSapHet::class)
            ->assertCanSeeTableRecords([$tonA01])
            ->assertTableColumnHidden('noi_khac_con')
            ->assertTableActionHidden('chuyen', $tonA01);
    }

    /** @return array<string, array{string, string, list<string>, list<class-string>}> */
    public static function bangTheoVaiTro(): array
    {
        $cho = ['Đơn chờ xác nhận', 'Đơn đang giao'];
        $tien = ['Doanh thu', 'Lãi gộp', 'Đơn bán'];

        return [
            'chu' => ['chu@example.com', 'DN', [...$tien, ...$cho, 'Chờ duyệt', 'Giá trị tồn kho'], self::THANH_PHAN],
            'quan ly' => ['ql.a01@example.com', 'A01', [...$cho, 'Chờ duyệt', ...$tien, 'Giá trị tồn kho'], [SoLieuTongQuan::class, DoanhThuTheoNgay::class, HangBanChay::class, HangSapHet::class]],
            // Quan ly khu vuc: tien truoc, khong ton kho, khong ban chay.
            'quan ly vung' => ['ql.mienbac@example.com', 'A-MB', [...$tien, ...$cho, 'Chờ duyệt'], [SoLieuTongQuan::class, DoanhThuTheoNgay::class, HangSapHet::class]],
            'ke toan' => ['ketoan@example.com', 'DN', [...$tien, ...$cho, 'Giá trị tồn kho'], self::THANH_PHAN],
            'thu ngan' => ['thungan.a01@example.com', 'A01', $cho, [SoLieuTongQuan::class]],
            'thu kho' => ['thukho.a01@example.com', 'A01', [], [HangSapHet::class]],
        ];
    }

    /**
     * @param  list<string>  $o
     * @param  list<class-string>  $duoc
     */
    #[DataProvider('bangTheoVaiTro')]
    public function test_moi_vai_tro_chi_thay_bang_cua_minh(string $email, string $ma, array $o, array $duoc): void
    {
        $this->lamViec($email, $ma);
        $this->get('/admin')->assertOk();

        foreach (self::THANH_PHAN as $thanhPhan) {
            $this->assertSame(in_array($thanhPhan, $duoc, true), $thanhPhan::canView(), $thanhPhan);
            if (! in_array($thanhPhan, $duoc, true)) {
                Livewire::test($thanhPhan)->assertForbidden();
            }
        }
        if ($o !== []) {
            $trang = Livewire::test(SoLieuTongQuan::class)->assertOk();
            $this->assertSame($o, array_map(fn (Stat $stat) => $stat->getLabel(), (fn (): array => $this->getStats())->call($trang->instance())));
        }
    }

    /** BC-05: theo don vi dang lam, khong theo bo loc cua trang, vi trang Cho duyet khong co bo loc do. */
    public function test_o_cho_duyet_bang_so_dong_o_trang_cho_duyet(): void
    {
        $thuKho = User::query()->where('email', 'thukho.a01@example.com')->sole()->id;
        $quanLy = User::query()->where('email', 'ql.a01@example.com')->sole()->id;
        $this->lamViec('ql.a01@example.com', 'A01');
        $this->assertSoLieu(['Chờ duyệt' => '0']);

        // Quan ly A01 khong tu duyet phieu minh lap; ban nhap chua cho duyet.
        foreach ([['A01', $thuKho], ['A01', $quanLy], ['A02', $thuKho], ['B01', $thuKho]] as [$ma, $lap]) {
            $this->phieuNhap($this->unit($ma)->id, $lap);
        }
        $this->phieuNhap($this->unit('A01')->id, $thuKho, 'ban_nhap');

        foreach ([['ql.a01@example.com', 'A01', 1], ['ql.mienbac@example.com', 'A-MB', 3], ['chu@example.com', 'DN', 4]] as [$email, $ma, $so]) {
            $this->lamViec($email, $ma);
            foreach ([[], ['ky' => 'thang-truoc', 'don_vi_id' => $this->unit('A02')->id]] as $loc) {
                $this->assertSoLieu(['Chờ duyệt' => (string) $so], $loc)->assertSeeHtml('href="'.PhieuChoDuyet::getUrl().'"');
            }
            Livewire::test(PhieuChoDuyet::class)->loadTable()->assertCountTableRecords($so);
        }

        // Cung nguoi do sang A02, noi chi la thu ngan: mat o.
        $this->lamViec('ql.a01@example.com', 'A02');
        Livewire::test(SoLieuTongQuan::class)->assertOk()->assertDontSee('Chờ duyệt');
    }

    /** Vai tro tu tao chi co quyen duyet van thay o, khong thay so khac. */
    public function test_chi_co_quyen_duyet_thi_chi_co_o_cho_duyet(): void
    {
        Role::query()->where('name', 'Thu ngân')->sole()->revokePermissionTo('ViewAny:DonHang')->givePermissionTo('Duyet:ChungTu');
        $this->lamViec('thungan.a01@example.com', 'A01');

        $trang = Livewire::test(SoLieuTongQuan::class)->assertOk();
        $this->assertSame(['Chờ duyệt'], array_map(fn (Stat $stat) => $stat->getLabel(), (fn (): array => $this->getStats())->call($trang->instance())));
    }

    /** Thanh phan mo boi chu roi goi tiep bang phien cua nguoi khac: moi yeu cau deu kiem lai. */
    public function test_goi_thang_thanh_phan_da_mo_boi_nguoi_khac_bi_chan(): void
    {
        foreach ([HangBanChay::class => 'ketoan@example.com', DoanhThuTheoChuoi::class => 'chu@example.com', SoLieuTongQuan::class => 'chu@example.com'] as $thanhPhan => $email) {
            $this->lamViec($email, 'DN');
            $trang = Livewire::test($thanhPhan)->assertOk();

            $this->lamViec('thukho.a01@example.com', 'A01');
            $trang->call('$refresh')->assertForbidden();
        }
    }

    public function test_nhan_vien_chi_thay_noi_dang_lam_va_khong_co_bo_loc(): void
    {
        $this->ton('B01', $this->bienThe('Het'), 0, 0);
        $this->don('B01', 5, null, trangThai: 'cho_xac_nhan', kenh: 'truc_tuyen');
        $b01 = ['don_vi_id' => $this->unit('B01')->id];

        $this->lamViec('thungan.a01@example.com', 'A01');
        $this->assertSoLieu(['Đơn chờ xác nhận' => '0'], $b01);
        $this->get('/admin')->assertOk()->assertDontSee('Mọi đơn vị trong phạm vi');

        $this->flushSession();
        $this->lamViec('thukho.a01@example.com', 'A01');
        Livewire::test(HangSapHet::class, ['pageFilters' => $b01])->assertCountTableRecords(0);
    }

    public function test_khong_co_quyen_nao_thi_khong_co_khoi_nao(): void
    {
        Role::query()->where('name', 'Thu ngân')->sole()->revokePermissionTo('ViewAny:DonHang');
        $this->lamViec('thungan.a01@example.com', 'A01');

        $this->get('/admin')->assertOk()->assertSee('Chưa có số liệu nào cho tài khoản này');
        foreach (self::THANH_PHAN as $thanhPhan) {
            $this->assertFalse($thanhPhan::canView());
            Livewire::test($thanhPhan)->assertForbidden();
        }
    }

    public function test_bo_cuc_theo_viec_cua_nguoi_xem(): void
    {
        $xep = fn (): array => array_values(array_map(
            fn (string $lop): array => [$lop, app($lop)->getColumnSpan()],
            array_filter(array_intersect(Filament::getWidgets(), [...self::THANH_PHAN, SoSanhCuaHang::class]), fn (string $lop): bool => $lop::canView()),
        ));

        $this->lamViec('ql.a01@example.com', 'A01');
        $this->assertSame([[SoLieuTongQuan::class, 'full'], [DoanhThuTheoNgay::class, 'full'], [HangSapHet::class, 'full'], [HangBanChay::class, 'full']], $xep());

        $this->lamViec('ql.mienbac@example.com', 'A-MB');
        $this->assertSame([[SoLieuTongQuan::class, 'full'], [DoanhThuTheoNgay::class, 'full'], [SoSanhCuaHang::class, 'full'], [HangSapHet::class, 'full']], $xep());

        $this->lamViec('ketoan@example.com', 'DN');
        $this->assertSame([[SoLieuTongQuan::class, 'full'], [DoanhThuTheoNgay::class, 'full'], [DoanhThuTheoChuoi::class, 'full'], [HangBanChay::class, 1], [HangSapHet::class, 1]], $xep());

        $this->lamViec('thukho.a01@example.com', 'A01');
        $this->assertSame([[HangSapHet::class, 'full']], $xep());

        // Vai tro tu tao co ca hai quyen nhan vien.
        Role::query()->where('name', 'Thu ngân')->sole()->givePermissionTo('ViewAny:BienDongKho');
        $this->lamViec('thungan.a01@example.com', 'A01');
        $this->assertSame([[SoLieuTongQuan::class, 'full'], [HangSapHet::class, 'full']], $xep());
        $this->get('/admin')->assertDontSee('Chưa có số liệu nào');
    }

    public function test_chua_co_du_lieu_va_ngay_loc_sai_khong_loi(): void
    {
        $this->lamViec('ql.a01@example.com', 'A01');

        $this->get('/admin')->assertOk()->assertSee('Mọi đơn vị trong phạm vi')->assertDontSee('filamentphp.com/docs');
        $this->get('/admin?filters[ky]=khac&filters[tu]=abc&filters[don_vi_id]=xyz')->assertOk();
        $this->assertSoLieu(['Doanh thu' => '0 ₫', 'Lãi gộp' => '0 ₫', 'Giá trị tồn kho' => '0 ₫'], ['ky' => 'khac', 'tu' => 'abc', 'den' => ['x']]);
        Livewire::test(HangBanChay::class)->assertSee('Chưa bán được hàng nào trong kỳ');
        Livewire::test(HangSapHet::class)->assertSee('Không có hàng nào hết hoặc sắp hết');
    }

    public function test_bo_loc_chi_liet_ke_don_vi_trong_pham_vi_va_shield_chi_co_mot_quyen(): void
    {
        $this->lamViec('ql.mienbac@example.com', 'A-MB');
        Livewire::test(TongQuan::class)
            ->assertSee(['A01', 'A02'])
            ->assertDontSee(['A11', 'B01'])
            ->assertSet('filters.ky', 'thang-nay');

        $this->assertEmpty(array_intersect(self::THANH_PHAN, array_keys(FilamentShield::getWidgets() ?? [])));
        $this->assertArrayNotHasKey(TongQuan::class, FilamentShield::getPages() ?? []);
    }

    /** Moi cua hang mot don, so tien khac hang de nhin tong biet gom nhung cua hang nao. */
    private function banMoiCuaHang(): void
    {
        $bienThe = $this->bienThe('Chung');
        foreach (['A01' => 1_000, 'A02' => 10_000, 'A11' => 100_000, 'B01' => 1_000_000, 'B02' => 10_000_000] as $ma => $tien) {
            $this->don($ma, $tien, '2026-12-12 03:00:00', [[$bienThe, 1, 0]]);
        }
    }

    /**
     * @param  array<string, string>  $mongDoi  [nhan o => gia tri]
     * @param  array<string, mixed>  $loc
     */
    private function assertSoLieu(array $mongDoi, array $loc = []): Testable
    {
        $trang = Livewire::test(SoLieuTongQuan::class, ['pageFilters' => $loc])->assertOk();
        $o = (fn (): array => $this->getStats())->call($trang->instance());
        $thucTe = array_combine(array_map(fn (Stat $stat) => $stat->getLabel(), $o), array_map(fn (Stat $stat) => $stat->getValue(), $o));

        $this->assertSame($mongDoi, array_intersect_key($thucTe, $mongDoi));

        return $trang;
    }

    /**
     * $tien la tien_hang (truoc giam gia, tru diem); tong_tien tru hai khoan do.
     *
     * @param  list<array{int, int, int, int|null, string|null}>  $dong  [bien the, so luong, gia von, don gia, thue suat]
     */
    private function don(string $ma, int $tien, ?string $luc, array $dong = [], ?int $donGoc = null, string $trangThai = 'hoan_thanh', string $kenh = 'tai_quay', int $tienGiamGia = 0, int $tienTruDiem = 0): int
    {
        $don = DB::table('don_hang')->insertGetId([
            'kenh' => $kenh, 'trang_thai' => $trangThai, 'don_vi_id' => $this->unit($ma)->id,
            'don_goc_id' => $donGoc, 'tien_hang' => $tien, 'tien_giam_gia' => $tienGiamGia, 'tien_tru_diem' => $tienTruDiem,
            'tong_tien' => $tien - $tienGiamGia - $tienTruDiem, 'hoan_thanh_luc' => $luc,
        ]);
        foreach ($dong as $d) {
            [$bienThe, $soLuong, $giaVon] = $d;
            DB::table('chi_tiet_don_hang')->insert([
                'don_hang_id' => $don, 'bien_the_id' => $bienThe, 'ten_hang' => 'Hàng', 'so_luong' => $soLuong,
                'don_gia' => $d[3] ?? 100_000, 'gia_von' => $giaVon, 'thue_suat' => $d[4] ?? '10',
            ]);
        }

        return $don;
    }

    private function bienThe(string $ma, bool $dangBan = true): int
    {
        $sanPham = DB::table('san_pham')->insertGetId(['ten' => 'Hàng '.$ma, 'duong_dan' => 'hang-'.$ma]);

        return DB::table('bien_the')->insertGetId(['san_pham_id' => $sanPham, 'ma_hang' => $ma, 'gia_ban' => 100_000, 'dang_hoat_dong' => $dangBan]);
    }

    private function ton(string $ma, int $bienThe, int $soLuong, int $toiThieu, int $giaVon = 0): TonKho
    {
        $id = DB::table('ton_kho')->insertGetId([
            'don_vi_id' => $this->unit($ma)->id, 'bien_the_id' => $bienThe, 'so_luong' => $soLuong,
            'ton_toi_thieu' => $toiThieu, 'gia_von_binh_quan' => $giaVon,
        ]);

        return TonKho::query()->findOrFail($id);
    }

    /** Bo quyen xu ly don cua vai tro Quan ly: thanh bang du moi khoi (nhu Ke toan) trong pham vi quan ly. */
    private function duBang(string $email, string $ma): void
    {
        Role::query()->where('name', 'Quản lý')->sole()->revokePermissionTo('XuLy:DonHang');
        $this->lamViec($email, $ma);
    }

    private function lamViec(string $email, string $ma): void
    {
        $this->actingAs(User::query()->where('email', $email)->firstOrFail()->workAt($this->unit($ma)));
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }
}
