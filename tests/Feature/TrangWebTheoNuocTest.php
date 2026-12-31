<?php

namespace Tests\Feature;

use App\Models\GiaBanTheoNuoc;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\LocSanPham;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Trang ban hang theo nuoc (OpenSpec da-quoc-gia, the 6, dac ta trang-web-theo-nuoc). */
class TrangWebTheoNuocTest extends TestCase
{
    use RefreshDatabase;

    /** Huyen trong danh sach gia cua kiem thu (danh sach that cua Lao dang cho chu). */
    private const HUYEN = 900001;

    private int $x;

    private int $y;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        // X ban o ca hai nuoc, Y chi ban o Viet Nam; ca hai con o A02 (Ha Noi) va L01 (Vieng Chan).
        $this->x = $this->bienTheCua('iphone-17-256gb');
        $this->y = (int) DB::table('bien_the')->where('san_pham_id', '!=', $this->spCua($this->x))->where('dang_hoat_dong', true)
            ->whereIn('id', DB::table('gia_ban_theo_nuoc')->select('bien_the_id'))->orderBy('id')->value('id');
        DB::table('gia_ban_theo_nuoc')->where('quoc_gia_id', GiaBanTheoNuoc::idNuoc('LA'))->delete();
        DB::table('gia_ban_theo_nuoc')->insert(['bien_the_id' => $this->x, 'quoc_gia_id' => GiaBanTheoNuoc::idNuoc('LA'), 'gia_ban' => 13_500_000]);
        DB::table('ton_kho')->delete();
        foreach (['A02', 'L01'] as $ma) {
            foreach ([$this->x, $this->y] as $bienThe) {
                DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe, 'so_luong' => 5, 'gia_von_binh_quan' => 1000]);
            }
        }
    }

    public function test_mac_dinh_viet_nam_ma_la_va_nuoc_chua_mo_deu_ve_viet_nam(): void
    {
        $this->chonNuoc(null);
        $this->assertSame('VN', NuocWeb::ma());
        $this->chonNuoc('XX');
        $this->assertSame('VN', NuocWeb::ma());

        // L01 chua nhan don web: Lao chua mo.
        $this->chonNuoc('LA');
        $this->assertSame(['VN' => 'Việt Nam'], NuocWeb::danhSach());
        $this->assertSame('VN', NuocWeb::ma());
        $this->get('/')->assertOk()->assertDontSee('Nước mua hàng');

        // Co cua hang nhan don nhung danh sach tinh, huyen Lao con rong: van chua mo.
        DB::table('org_units')->where('code', 'L01')->update(['nhan_don_truc_tuyen' => true]);
        $this->chonNuoc('LA');
        $this->assertSame('VN', NuocWeb::ma());

        $this->moLao();
        $this->assertSame(['VN' => 'Việt Nam', 'LA' => 'Lào'], NuocWeb::danhSach());
        $this->get('/')->assertOk()->assertSee('Nước mua hàng: Việt Nam')->assertSee('Lào');
    }

    public function test_chon_nuoc_ghi_cookie_va_lan_sau_van_theo_nuoc_do(): void
    {
        $this->moLao();

        $this->from(route('cua-hang'))->post(route('quoc-gia.chon'), ['ma' => 'LA'])
            ->assertRedirect(route('cua-hang'))->assertCookie(NuocWeb::COOKIE, 'LA');
        $this->post(route('quoc-gia.chon'), ['ma' => 'XX'])->assertCookie(NuocWeb::COOKIE, 'VN');

        $this->withCookie(NuocWeb::COOKIE, 'LA')->get('/')->assertOk()->assertSee('Nước mua hàng: Lào');
    }

    public function test_gia_va_hang_con_theo_nuoc_dang_chon(): void
    {
        $this->moLao();
        $vn = GiaBanTheoNuoc::query()->where(['bien_the_id' => $this->x, 'quoc_gia_id' => GiaBanTheoNuoc::idNuoc()])->value('gia_ban');
        $duongDanY = $this->duongDanCua($this->y);

        $this->get(route('san-pham', 'iphone-17-256gb').'?bt='.$this->x)->assertOk()
            ->assertSee(number_format($vn, 0, ',', '.').' ₫')->assertDontSee('13.500.000 ₭');
        $this->withCookie(NuocWeb::COOKIE, 'LA')->get(route('san-pham', 'iphone-17-256gb').'?bt='.$this->x)->assertOk()
            ->assertSee('13.500.000 ₭')->assertSee('"priceCurrency":"LAK"', false)->assertSee('Cửa hàng L01')->assertDontSee('Cửa hàng A02');

        // Chua ban o Lao: khong co trong danh muc, mo thang thi bao.
        $this->chonNuoc('LA');
        $dangBan = (new LocSanPham)->goc()->pluck('san_pham.id')->all();
        $this->assertContains($this->spCua($this->x), $dangBan);
        $this->assertNotContains($this->spCua($this->y), $dangBan);
        $this->withCookie(NuocWeb::COOKIE, 'LA')->get(route('san-pham', $duongDanY))
            ->assertRedirect(route('cua-hang'))->assertSessionHas('khong_con_ban', 'Sản phẩm này chưa bán ở Lào.');
        Livewire::withCookie(NuocWeb::COOKIE, 'LA')->test('pages::cua-hang')
            ->assertSee('13.500.000 ₭')->assertDontSee('₫');
    }

    public function test_chi_cua_hang_lao_con_hang_thi_khach_viet_nam_thay_het_hang(): void
    {
        $this->moLao();
        DB::table('ton_kho')->where('don_vi_id', $this->donVi('A02'))->delete();

        $this->chonNuoc('VN');
        $khung = DanhMucWeb::khung();
        $this->assertNotContains($this->donVi('L01'), array_keys($khung['cuaHang']));
        $this->assertSame([], collect(DanhMucWeb::chiTiet('iphone-17-256gb', array_keys($khung['cuaHang']))['bienThe'])->firstWhere('id', $this->x)['kho']);
        $this->get(route('san-pham', 'iphone-17-256gb').'?bt='.$this->x)->assertOk()->assertDontSee('Cửa hàng L01');

        $this->chonNuoc('LA');
        $khung = DanhMucWeb::khung();
        $this->assertSame([$this->donVi('L01')], collect(DanhMucWeb::chiTiet('iphone-17-256gb', array_keys($khung['cuaHang']))['bienThe'])->firstWhere('id', $this->x)['kho']);
    }

    public function test_khoa_dem_danh_muc_kem_ma_nuoc(): void
    {
        $this->moLao();
        $this->chonNuoc('VN');
        $this->assertSame('vn', DanhMucWeb::nho('thu-nuoc', fn () => 'vn'));
        $this->chonNuoc('LA');
        $this->assertSame('la', DanhMucWeb::nho('thu-nuoc', fn () => 'la'));
        $this->chonNuoc('VN');
        $this->assertSame('vn', DanhMucWeb::nho('thu-nuoc', fn () => 'khac'));
    }

    public function test_doi_sang_lao_gio_giu_mon_danh_dau_chua_ban_va_khoa_dat_hang(): void
    {
        $this->moLao();
        $khach = User::factory()->create();
        $this->chonNuoc('VN');
        GioHang::them($this->x);
        GioHang::them($this->y);

        $this->chonNuoc('LA');
        $this->assertSame('Chưa bán ở Lào', GioHang::them($this->y));
        $gio = GioHang::chiTiet();
        $this->assertSame([null, 13_500_000], array_column($gio['dong'], 'gia'));
        $this->assertSame(['tong' => 13_500_000, 'boDi' => 0, 'chuaBan' => 1], array_intersect_key($gio, array_flip(['tong', 'boDi', 'chuaBan'])));

        NoiGiao::chon(self::HUYEN);
        $trang = Livewire::withCookie(NuocWeb::COOKIE, 'LA')->actingAs($khach)->test('pages::gio-hang')
            ->assertSee('Chưa bán ở Lào')->assertSee('13.500.000 ₭')->assertSee('Bỏ món đó khỏi giỏ để đặt hàng')
            ->assertDontSee('Chuyển khoản QR trước')
            ->set('ten', 'Souk')->set('so_dien_thoai', '+856 20 5555 1234')->set('dia_chi', 'Bản Sisavath')
            ->call('datHang')->assertHasErrors('dat_hang');
        $this->assertSame(0, DB::table('don_hang')->count());
        $this->assertEquals([$this->x => 1, $this->y => 1], GioHang::lay());

        $trang->call('doiSoLuong', $this->y, 0)->call('datHang')->assertHasNoErrors()->assertRedirect();
        $don = DB::table('don_hang')->sole();
        $this->assertSame($this->donVi('L01'), (int) $don->don_vi_id);
        $this->assertSame(13_500_000, (int) $don->tong_tien);
        $this->assertSame('+8562055551234', $don->so_dien_thoai_nhan);
        $this->assertSame(13_500_000, (int) DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->value('don_gia'));
    }

    public function test_may_chu_tu_choi_noi_giao_nuoc_khac_va_mon_chua_ban(): void
    {
        $this->moLao();
        $khach = User::factory()->create();
        $nguoiNhan = ['ten' => 'Souk', 'so_dien_thoai' => '+8562055551234', 'dia_chi' => 'Bản Sisavath'];
        $this->chonNuoc('LA');

        // Dang chon Lao ma gui noi giao o Ha Noi (gan A02): khong duoc giao cho cua hang Viet Nam.
        $this->assertBiTuChoi(fn () => app(DatHang::class)->handle($khach, [$this->x => 1], 21.0362, 105.7906, $nguoiNhan, 13_500_000), 'Nơi giao không thuộc Lào');
        // Gia Viet Nam gui len khi dang chon Lao.
        $vn = (int) GiaBanTheoNuoc::query()->where(['bien_the_id' => $this->x, 'quoc_gia_id' => GiaBanTheoNuoc::idNuoc()])->value('gia_ban');
        $this->assertBiTuChoi(fn () => app(DatHang::class)->handle($khach, [$this->x => 1], 17.97, 102.61, $nguoiNhan, $vn), 'giá vừa thay đổi');
        // Mon chua ban o Lao.
        $this->assertBiTuChoi(fn () => app(DatHang::class)->handle($khach, [$this->y => 1], 17.97, 102.61, $nguoiNhan, 0), 'không còn bán ở Lào');
        $this->assertSame(0, DB::table('don_hang')->count());
    }

    public function test_chon_noi_giao_o_lao_theo_tinh_huyen(): void
    {
        $this->moLao();
        Livewire::withCookie(NuocWeb::COOKIE, 'LA')->test('noi-giao')
            ->assertSee('Huyện')->assertSee('Thủ đô Viêng Chăn')->assertDontSee('Hà Nội')
            ->set('tinh', '9001')->set('phuong', (string) self::HUYEN)->assertDispatched('doi-noi-giao');

        $this->assertSame(self::HUYEN, session('phuong_giao_LA'));
        $this->assertFalse(session()->has('phuong_giao'));
        $this->chonNuoc('LA');
        $this->assertSame('Thủ đô Viêng Chăn', NoiGiao::daChon()['tinh']);
    }

    /** Mo Lao: L01 nhan don web, va danh sach tinh, huyen gia (danh sach that dang cho chu). */
    private function moLao(): void
    {
        DB::table('org_units')->where('code', 'L01')->update(['nhan_don_truc_tuyen' => true]);
        $tep = tempnam(sys_get_temp_dir(), 'tinh-huyen-lao').'.php';
        file_put_contents($tep, '<?php return '.var_export([9001 => ['Thủ đô Viêng Chăn', [
            self::HUYEN => ['Huyện Thử Một', 17.97, 102.61],
            900002 => ['Huyện Thử Hai', 18.05, 102.65],
        ]]], true).';');
        $this->beforeApplicationDestroyed(fn () => @unlink($tep));
        config(['quoc-gia.LA.noi_giao.tep' => $tep]);
    }

    /** Dat nuoc cho loi goi thang lop ho tro trong kiem thu (khong qua HTTP). */
    private function chonNuoc(?string $ma): void
    {
        request()->cookies->set(NuocWeb::COOKIE, $ma);
        request()->attributes->remove(NuocWeb::COOKIE);
    }

    private function assertBiTuChoi(callable $viec, string $chua): void
    {
        try {
            $viec();
            $this->fail('Khong bi tu choi: '.$chua);
        } catch (ValidationException $loi) {
            $this->assertStringContainsString($chua, $loi->getMessage());
        }
    }

    private function bienTheCua(string $duongDan): int
    {
        return (int) DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('san_pham.duong_dan', $duongDan)->orderBy('bien_the.id')->value('bien_the.id');
    }

    private function spCua(int $bienThe): int
    {
        return (int) DB::table('bien_the')->where('id', $bienThe)->value('san_pham_id');
    }

    private function duongDanCua(int $bienThe): string
    {
        return (string) DB::table('san_pham')->where('id', $this->spCua($bienThe))->value('duong_dan');
    }

    private function donVi(string $ma): int
    {
        return (int) DB::table('org_units')->where('code', $ma)->value('id');
    }
}
