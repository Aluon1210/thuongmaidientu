<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\DonTrucTuyen\Events\DonDaHuy;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Actions\LapHoaDon;
use App\Modules\HoaDonVanHanh\Filament\Pages\HoaDonChuaGui;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDon;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDonGiaLap;
use App\Modules\HoaDonVanHanh\Support\KetQuaHoaDon;
use App\Modules\HoaDonVanHanh\Support\YeuCauHoaDon;
use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hoa don dieu chinh khi tra hang, huy don (the HD-03). Hang doi trong kiem thu la sync.
 */
class HoaDonDieuChinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    /** Ban gia lap, ghi lai moi lan phat hanh. */
    private DuongTruyenHoaDon $duongTruyen;

    private int $gia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => '10']);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $this->withSession([SetActiveOrgUnit::SESSION_KEY => $this->donVi('A02')]);
        $this->gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');

        $this->duongTruyen = new class(new DuongTruyenHoaDonGiaLap) implements DuongTruyenHoaDon
        {
            /** @var list<array{string, string|null, YeuCauHoaDon}> [ham, so hoa don goc, yeu cau] */
            public array $daPhat = [];

            public function __construct(public DuongTruyenHoaDonGiaLap $giaLap) {}

            public function gui(YeuCauHoaDon $yeuCau): KetQuaHoaDon
            {
                return $this->ghi('gui', null, $yeuCau, $this->giaLap->gui($yeuCau));
            }

            public function tra(string $maDon): ?KetQuaHoaDon
            {
                return $this->giaLap->tra($maDon);
            }

            public function thayThe(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon
            {
                return $this->ghi('thayThe', $soHoaDonGoc, $yeuCau, $this->giaLap->thayThe($soHoaDonGoc, $yeuCau));
            }

            public function dieuChinh(string $soHoaDonGoc, YeuCauHoaDon $yeuCau): KetQuaHoaDon
            {
                return $this->ghi('dieuChinh', $soHoaDonGoc, $yeuCau, $this->giaLap->dieuChinh($soHoaDonGoc, $yeuCau));
            }

            private function ghi(string $ham, ?string $so, YeuCauHoaDon $yeuCau, KetQuaHoaDon $ketQua): KetQuaHoaDon
            {
                if ($ketQua->soHoaDon !== null) {
                    $this->daPhat[] = [$ham, $so, $yeuCau];
                }

                return $ketQua;
            }
        };
        $this->app->instance(DuongTruyenHoaDon::class, $this->duongTruyen);
    }

    private function ban(int $soLuong = 3): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => $soLuong],
            'tong_da_xem' => $this->gia * $soLuong,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $this->gia * $soLuong]],
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);
    }

    private function tra(DonHang $don, int $soLuong = 1): DonHang
    {
        return app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->firstOrFail()->id => $soLuong], 'Hàng lỗi');
    }

    private function huy(DonHang $don): void
    {
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don->id, 'Khách đổi ý');
    }

    private function goc(DonHang $don): HoaDonDienTu
    {
        return HoaDonDienTu::query()->where(['don_hang_id' => $don->id, 'loai' => 'goc'])->sole();
    }

    /** @return list<array{string, string, string|null}> [loai, trang thai, so] cua cac dong noi ve hoa don goc */
    private function con(DonHang $don): array
    {
        return HoaDonDienTu::query()->where('hoa_don_goc_id', $this->goc($don)->id)->orderBy('id')->get()
            ->map(fn (HoaDonDienTu $h): array => [$h->loai, $h->trang_thai, $h->so_hoa_don])->values()->all();
    }

    /** @return array{list<int>, int} [so luong tung dong, tong tien] cua lan phat hanh thu $i */
    private function noiDung(int $i): array
    {
        $yeuCau = $this->duongTruyen->daPhat[$i][2];

        return [array_column($yeuCau->dong, 'soLuong'), $yeuCau->tongTien];
    }

    public function test_tra_nhieu_lan_moi_lan_mot_hoa_don_dieu_chinh_giam_tham_chieu_goc(): void
    {
        $don = $this->ban();
        $tra1 = $this->tra($don);
        $this->tra($don, 2);

        $this->assertSame([['dieu_chinh', 'da_gui', 'GL000002'], ['dieu_chinh', 'da_gui', 'GL000003']], $this->con($don));
        [$ham, $so, $yeuCau] = $this->duongTruyen->daPhat[1];
        $this->assertSame(['dieuChinh', 'GL000001', '1C26TGL', $tra1->ma()], [$ham, $so, $yeuCau->kyHieuGoc, $yeuCau->maDon]);
        $this->assertTrue($this->goc($don)->gui_luc->equalTo($yeuCau->ngayGoc));
        $this->assertSame([[-1], -$this->gia], $this->noiDung(1));
        $this->assertSame([[-2], -2 * $this->gia], $this->noiDung(2));
        // Tong giam dung bang gia tri goc, khong vuot.
        $this->assertSame(0, array_sum(array_map(fn (array $p): int => $p[2]->tongTien, $this->duongTruyen->daPhat)));
        // Hoa don giay cua don ban van la so goc.
        $this->get(route('hoa-don.in', ['ma' => $don->ma()]))->assertSee('GL000001')->assertDontSee('GL000002');
    }

    public function test_huy_sau_khi_phat_hanh_dieu_chinh_giam_toan_bo(): void
    {
        $don = $this->ban();
        $this->huy($don);

        $this->assertSame([['dieu_chinh', 'da_gui', 'GL000002']], $this->con($don));
        $this->assertSame([[-3], -3 * $this->gia], $this->noiDung(1));
        $this->assertSame($don->ma().'-HUY', $this->duongTruyen->daPhat[1][2]->maDon);
    }

    public function test_goc_chua_phat_hanh_thi_sua_goc_khong_lap_dieu_chinh(): void
    {
        $this->duongTruyen->giaLap->duaVaoTuChoi('DH000001', 'Sai dữ liệu.');
        $don = $this->ban();
        $this->assertSame('DH000001', $don->ma());
        $this->assertSame('loi', $this->goc($don)->trang_thai);
        $this->duongTruyen->giaLap->duaVaoLoiMang('DH000001');
        $this->tra($don);

        // Gui lai goc van hong: phan tra da gop vao goc, khong co gi de gui rieng.
        $this->assertSame([['dieu_chinh', 'bo', null]], $this->con($don));
        $this->assertSame(1, app(LapHoaDon::class)->guiSot());

        $this->assertSame('da_gui', $this->goc($don)->trang_thai);
        $this->assertCount(1, $this->duongTruyen->daPhat);
        $this->assertSame([[2], 2 * $this->gia], $this->noiDung(0));
    }

    public function test_huy_hoac_tra_het_khi_goc_chua_phat_hanh_thi_bo_goc(): void
    {
        $this->duongTruyen->giaLap->duaVaoLoiMang('DH000001');
        $huy = $this->ban();
        $this->huy($huy);
        $this->duongTruyen->giaLap->duaVaoLoiMang('DH000002');
        $tra = $this->ban();
        $this->tra($tra, 3);

        foreach ([$huy, $tra] as $don) {
            $this->assertSame('bo', $this->goc($don)->trang_thai);
            $this->assertSame([['dieu_chinh', 'bo', null]], $this->con($don));
        }
        $this->assertSame(0, app(LapHoaDon::class)->guiSot());
        $this->assertSame([], $this->duongTruyen->daPhat);
        $this->get(route('hoa-don.in', ['ma' => $huy->ma()]))->assertDontSee('Hóa đơn điện tử');
    }

    public function test_goc_da_toi_noi_nhung_mat_cau_tra_loi_thi_van_lap_dieu_chinh(): void
    {
        $don = $this->ban();
        $this->goc($don)->forceFill(['trang_thai' => 'loi', 'so_hoa_don' => null])->save();
        $this->tra($don);

        $this->assertSame(['da_gui', 'GL000001'], [$this->goc($don)->trang_thai, $this->goc($don)->so_hoa_don]);
        $this->assertSame([['dieu_chinh', 'da_gui', 'GL000002']], $this->con($don));
        $this->assertSame([[-1], -$this->gia], $this->noiDung(1));
    }

    public function test_gui_dieu_chinh_hong_khong_lam_hong_viec_tra_roi_thu_lai(): void
    {
        $don = $this->ban();
        $this->duongTruyen->giaLap->duaVaoLoiMang('DH000002');
        $tra = $this->tra($don);

        $this->assertSame(['DH000002', 'hoan_thanh'], [$tra->ma(), $tra->trang_thai]);
        $this->assertSame([['dieu_chinh', 'loi', null]], $this->con($don));

        $this->artisan('hoa-don:gui-sot')->assertSuccessful();

        $this->assertSame([['dieu_chinh', 'da_gui', 'GL000002']], $this->con($don));
        $this->assertCount(2, $this->duongTruyen->daPhat);
    }

    public function test_bam_cung_luc_chi_ra_mot_hoa_don_dieu_chinh(): void
    {
        $don = $this->ban(2);
        $huy = $this->ban(2);
        $this->duongTruyen->giaLap->duaVaoLoiMang('DH000003');
        $tra = $this->tra($don);
        $this->huy($huy);
        $dong = HoaDonDienTu::query()->where('don_hang_id', $tra->id)->sole();

        // May khac dang gui dong nay.
        $khoa = Cache::lock('hoa-don-dien-tu:'.$dong->id, 120);
        $this->assertTrue($khoa->get());
        $this->assertNull(app(LapHoaDon::class)->gui($dong->id));
        $khoa->release();

        DonHoanThanh::dispatch($tra->id);
        DonDaHuy::dispatch($huy->id);
        app(LapHoaDon::class)->gui($dong->id);

        $this->assertCount(1, $this->con($don));
        $this->assertCount(1, $this->con($huy));
        $this->assertCount(4, $this->duongTruyen->daPhat);
    }

    public function test_cau_hinh_thay_the_lap_hoa_don_thay_the_noi_tiep(): void
    {
        config(['services.hoa_don_dien_tu.cach_dieu_chinh' => 'thay_the']);
        $don = $this->ban();
        $this->duongTruyen->giaLap->duaVaoLoiMang('DH000002');
        $this->tra($don);
        // Lan truoc chua phat hanh thi lan sau phai cho; doi cau hinh giua chung khong tron hai cach.
        config(['services.hoa_don_dien_tu.cach_dieu_chinh' => 'dieu_chinh']);
        $this->tra($don);
        $this->assertSame([['thay_the', 'loi', null], ['thay_the', 'cho_gui', null]], $this->con($don));

        app(LapHoaDon::class)->guiSot();

        $this->assertSame(['thayThe', 'GL000001'], array_slice($this->duongTruyen->daPhat[1], 0, 2));
        $this->assertSame(['thayThe', 'GL000002'], array_slice($this->duongTruyen->daPhat[2], 0, 2));
        $this->assertSame([[2], 2 * $this->gia], $this->noiDung(1));
        $this->assertSame([[1], $this->gia], $this->noiDung(2));
    }

    public function test_don_khong_co_hoa_don_thi_khong_lap_dieu_chinh(): void
    {
        $don = $this->ban();
        HoaDonDienTu::query()->delete();
        $this->tra($don);

        $this->assertSame(0, HoaDonDienTu::query()->count());
    }

    public function test_trang_quan_tri_hien_dieu_chinh_duoi_hoa_don_goc(): void
    {
        $don = $this->ban();
        $this->ban(1);
        $this->tra($don);
        $this->actingAs($this->nhanVien('ketoan@example.com')->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()));
        [$goc1, $goc2, $dieuChinh] = HoaDonDienTu::query()->orderBy('id')->get()->all();

        Livewire::test(HoaDonChuaGui::class)
            ->assertCanNotSeeTableRecords([$goc1, $goc2, $dieuChinh])
            ->filterTable('xem', 'da_gui')
            ->assertCanSeeTableRecords([$goc2, $goc1, $dieuChinh], inOrder: true)
            ->assertSee('Cho số GL000001, ký hiệu 1C26TGL')
            ->assertTableActionHidden('guiLai', $dieuChinh);
    }
}
