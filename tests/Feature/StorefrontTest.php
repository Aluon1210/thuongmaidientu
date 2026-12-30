<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'iphone-17-256gb';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }

    public function test_trang_cua_hang_mo_duoc_khi_chua_dang_nhap(): void
    {
        $this->get(route('cua-hang'))
            ->assertOk()
            ->assertSee('Tất cả sản phẩm')
            ->assertSee('Tìm thấy');
    }

    public function test_duong_dan_loc_san_danh_muc_va_hang(): void
    {
        $this->get(route('cua-hang', ['nhom' => 'dien-thoai', 'con' => ['iphone']]))
            ->assertOk()
            ->assertSee('iPhone 17 256GB')
            ->assertDontSee('Samsung Galaxy S26 Ultra');
    }

    public function test_cac_nhom_loc_ket_hop_va_dem_bo_qua_chinh_nhom_do(): void
    {
        $trang = Livewire::test('pages::cua-hang')
            ->call('chonNhom', 'dien-thoai')
            ->set('gia', ['20-30'])
            ->set('tt', ['dung-luong:1TB'])
            ->instance()->trang;

        $this->assertSame(['Samsung Galaxy S26 Ultra 12GB/256GB'], array_column($trang['sanPham'], 'ten'));
        // Dien thoai co ban 1TB: 17 Pro Max (tren 30 trieu), S26 Ultra (20-30), Xiaomi 17T Pro (10-20).
        $this->assertSame(1, $trang['dem']['gia']['10-20']);
        $this->assertSame(1, $trang['dem']['gia']['tren-30']);
    }

    public function test_doi_danh_muc_bo_hang_va_thuoc_tinh_cua_danh_muc_cu(): void
    {
        Livewire::test('pages::cua-hang')
            ->call('chonNhom', 'dien-thoai', 'iphone')
            ->set('tt', ['mau:Đen'])
            ->set('bh', ['12'])
            ->call('chonNhom', 'laptop')
            ->assertSet('con', [])
            ->assertSet('tt', [])
            ->assertSet('bh', ['12']);
    }

    public function test_gia_tri_la_tu_duong_dan_bi_bo_qua(): void
    {
        Livewire::withQueryParams(['nhom' => 'khong-co', 'con' => ['iphone'], 'sap' => 'xyz', 'tu' => '-5'])
            ->test('pages::cua-hang')
            ->assertOk()
            ->assertSet('nhom', '')
            ->assertSet('con', [])
            ->assertSet('sap', 'gan')
            ->assertSet('tu', '');
    }

    public function test_bo_chi_nhan_khoa_bo_loc_hop_le(): void
    {
        Livewire::test('pages::cua-hang')
            ->call('chonNhom', 'dien-thoai')
            ->set('con', ['iphone', 'samsung'])
            ->call('bo', 'con', 'iphone')
            ->assertSet('con', ['samsung'])
            ->call('bo', 'nhom', 'dien-thoai')
            ->assertSet('nhom', 'dien-thoai');
    }

    public function test_khoang_gia_tu_nhap_dao_chieu_va_bao_loi_khi_sai(): void
    {
        Livewire::test('pages::cua-hang')
            ->set('tuNhap', '20')
            ->set('denNhap', '5,5')
            ->call('apDungGia')
            ->assertHasNoErrors()
            ->assertSet('tu', '5500000')
            ->assertSet('den', '20000000')
            ->set('tuNhap', 'abc')
            ->call('apDungGia')
            ->assertHasErrors('gia')
            ->assertSet('tu', '5500000');
    }

    public function test_tim_khong_dau_va_xep_theo_cua_hang_gan_noi_giao(): void
    {
        // Phuong Sai Gon.
        NoiGiao::chon(26740);
        $trang = Livewire::test('pages::cua-hang')
            ->set('q', 'dien thoai samsung')
            ->instance()->trang;

        $this->assertSame(4, $trang['tong']);
        $this->assertSame('A11', $trang['sanPham'][0]['gan']['ma']);
    }

    public function test_bo_loc_giao_duoc_dung_dau_chi_mo_hai_nhom_va_nhom_dai_co_xem_them(): void
    {
        $trang = Livewire::test('pages::cua-hang')->assertDontSee('chip-nhom', false)->call('chonNhom', 'dien-thoai')->assertSee('chip-nhom', false);
        $nhomLoc = $trang->instance()->trang['nhomLoc'];
        $this->assertSame('kho', $nhomLoc[0]['khoa']);
        $this->assertSame(2, preg_match_all('/<details class="nhom-loc"\s+open/', $trang->html()));

        $dai = collect($nhomLoc)->first(fn (array $nl) => $nl['bien'] === 'tt' && count($nl['lua_chon']) > 6);
        $this->assertNotNull($dai);
        $trang->assertSee('Xem thêm')->assertSee('lua-chon--thua', false);

        // Lua chon nam sau "Xem them" van loc duoc va khong bi giau khi dang tick.
        $an = (string) array_keys($dai['lua_chon'])[6];
        $truoc = substr_count($trang->html(), 'lua-chon--thua');
        $trang->set('tt', [$an]);
        $this->assertGreaterThan(0, $trang->instance()->trang['tong']);
        $this->assertSame($truoc - 1, substr_count($trang->html(), 'lua-chon--thua'));
    }

    public function test_xem_them_hien_them_mot_trang(): void
    {
        $component = Livewire::test('pages::cua-hang');
        $this->assertCount(12, $component->instance()->trang['sanPham']);

        $this->assertCount(24, $component->call('xemThem')->instance()->trang['sanPham']);
    }

    public function test_san_pham_chua_dang_hoac_ngung_ban_khong_hien_va_khong_duoc_dem(): void
    {
        $tong = $this->trang()['tongTatCa'];

        DB::table('san_pham')->where('duong_dan', self::IPHONE)->update(['trang_thai' => 'ban_nhap']);
        DB::table('san_pham')->where('duong_dan', 'iphone-air-256gb')->update(['dang_luc' => now()->addDay()]);
        DB::table('san_pham')->where('duong_dan', 'iphone-16e-128gb')->update(['dang_hoat_dong' => false]);
        // Ghi thang bang DB::table khong co su kien model nen phai tu xoa dem.
        DanhMucWeb::xoaDem();

        $this->assertSame($tong - 3, $this->trang()['tongTatCa']);
        $this->assertSame($tong - 3, $this->trang()['tong']);
    }

    public function test_bien_the_da_tat_khong_tinh_gia_thuoc_tinh_va_ton_kho(): void
    {
        // Du lieu mau don ton kho vao bien the dau, nen tat bien the do la het hang.
        $bienThe = DB::table('bien_the')->where('san_pham_id', $this->idSanPham(self::IPHONE))->orderBy('id')->value('id');
        DB::table('bien_the')->where('id', $bienThe)->update(['thuoc_tinh_2' => 'Hồng phấn', 'dang_hoat_dong' => false]);
        $this->datGia($bienThe, 1000);

        $sp = $this->sanPham(self::IPHONE);

        $this->assertSame(22_990_000, $sp['gia']);
        $this->assertNotContains('Hồng phấn', $sp['tt']['Màu']);
        $this->assertNull($sp['gan']);
    }

    public function test_cua_hang_thieu_toa_do_khong_hien_km_va_khong_cho_them_vao_gio(): void
    {
        DB::table('org_units')->update(['latitude' => null, 'longitude' => null]);

        $this->assertNull($this->sanPham(self::IPHONE)['gan']['km']);

        $this->get(route('cua-hang', ['q' => 'iphone 17 256gb']))
            ->assertSeeText('Còn ở Cửa hàng')
            ->assertDontSee(' km</p>', false)
            ->assertDontSee('themVaoGio', false);
    }

    public function test_chua_co_san_pham_thi_bao_trang_trong(): void
    {
        DB::table('san_pham')->update(['trang_thai' => 'ban_nhap']);

        $this->get(route('cua-hang'))
            ->assertOk()
            ->assertSee('Cửa hàng chưa có sản phẩm')
            ->assertDontSee('iPhone 17 256GB');
    }

    public function test_chi_tinh_danh_gia_da_duyet(): void
    {
        $this->assertSame(0, $this->sanPham(self::IPHONE)['dg']);
        $this->get(route('cua-hang'))->assertDontSee('sp__sao', false);

        $id = $this->idSanPham(self::IPHONE);
        DB::table('danh_gia')->insert([
            ['san_pham_id' => $id, 'ho_ten' => 'A', 'so_sao' => 5, 'trang_thai' => 'da_duyet'],
            ['san_pham_id' => $id, 'ho_ten' => 'B', 'so_sao' => 1, 'trang_thai' => 'cho_duyet'],
        ]);

        $sp = $this->sanPham(self::IPHONE);
        $this->assertSame([5.0, 1], [$sp['sao'], $sp['dg']]);
    }

    public function test_ban_chay_theo_don_hoan_thanh(): void
    {
        $bienThe = DB::table('bien_the')->where('san_pham_id', $this->idSanPham(self::IPHONE))->value('id');
        $don = DB::table('don_hang')->insertGetId([
            'kenh' => 'tai_quay',
            'trang_thai' => 'hoan_thanh',
            'don_vi_id' => DB::table('org_units')->where('code', 'A01')->value('id'),
            'tien_hang' => 0,
            'tong_tien' => 0,
        ]);
        DB::table('chi_tiet_don_hang')->insert([
            'don_hang_id' => $don, 'bien_the_id' => $bienThe, 'ten_hang' => 'iPhone', 'so_luong' => 3,
            'don_gia' => 0, 'gia_von' => 0, 'thue_suat' => '10',
        ]);

        $trang = Livewire::test('pages::cua-hang')->set('sap', 'ban')->instance()->trang;

        $this->assertSame([self::IPHONE, 3], [$trang['sanPham'][0]['ma'], $trang['sanPham'][0]['ban']]);

        // Khong cong lai moi don o moi lan mo trang; so moi hien sau 10 phut.
        DB::table('chi_tiet_don_hang')->update(['so_luong' => 9]);
        $this->assertSame(3, $this->sanPham(self::IPHONE)['ban']);
        $this->travel(11)->minutes();
        $this->assertSame(9, $this->sanPham(self::IPHONE)['ban']);
    }

    public function test_so_cau_truy_van_khong_tang_theo_so_san_pham(): void
    {
        $dem = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('cua-hang'))->assertOk();

            return count(DB::getQueryLog());
        };
        DB::table('san_pham')->where('duong_dan', '!=', self::IPHONE)->update(['trang_thai' => 'ban_nhap']);
        // Lan dau con doc so "Da ban" vao bo nho tam, khong tinh.
        $dem();
        $motSanPham = $dem();
        DB::table('san_pham')->update(['trang_thai' => 'da_dang']);

        $this->assertSame($motSanPham, $dem());
    }

    /** @return array<string, mixed> */
    private function trang(): array
    {
        return Livewire::test('pages::cua-hang')->instance()->trang;
    }

    /** @return array<string, mixed> */
    private function sanPham(string $duongDan): array
    {
        $component = Livewire::test('pages::cua-hang');
        for ($lan = 0; $lan < 5; $lan++) {
            $component->call('xemThem');
        }

        $trang = $component->instance()->trang;

        return collect($trang['sanPham'])->firstWhere('ma', $duongDan);
    }

    private function idSanPham(string $duongDan): int
    {
        return (int) DB::table('san_pham')->where('duong_dan', $duongDan)->value('id');
    }
}
