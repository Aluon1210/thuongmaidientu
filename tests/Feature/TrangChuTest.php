<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class TrangChuTest extends TestCase
{
    use RefreshDatabase;

    public function test_du_cac_phan_va_dan_sang_danh_muc_da_loc(): void
    {
        $this->coDuLieu();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Có sẵn ở cửa hàng gần bạn.', 'Danh mục', 'Đang xem quanh phường Cầu Giấy', 'Một giá, mua ở đâu cũng vậy.', 'cửa hàng gần bạn mang đến', 'Chỉ đường'])
            ->assertSee(route('cua-hang', ['nhom' => 'dien-thoai']), false);
    }

    public function test_doi_noi_giao_thi_cua_hang_gan_doi_va_cac_trang_dung_chung(): void
    {
        $this->coDuLieu();

        $trang = Livewire::test('pages::trang-chu')->assertSee('Đang xem quanh phường Cầu Giấy');
        Livewire::test('pages::cua-hang')->assertSee('Đang xem quanh phường Cầu Giấy');
        NoiGiao::chon(26740);
        $trang->dispatch('doi-noi-giao')->assertSee('Có sẵn quanh phường Sài Gòn')->assertDontSee('Đang xem quanh');

        $coSan = $trang->instance()->coSan;
        $this->assertNotEmpty($coSan);
        $this->assertLessThanOrEqual(8, count($coSan));
        $this->assertSame('A11', $coSan[0]['gan']['ma']);

        Livewire::test('pages::cua-hang')->assertSee('gần phường Sài Gòn nhất')->assertDontSee('Đang xem quanh');
    }

    public function test_hien_ba_cua_hang_gan_nhat_con_lai_thu_gon_va_khong_co_thanh_danh_muc(): void
    {
        $this->coDuLieu();

        $html = $this->get(route('home'))->assertOk()->assertDontSee('danh-muc-ngang', false)->getContent();
        [$hienSan, $thuGon] = explode('<details class="them-cua-hang"', $html);
        $conLai = substr_count($thuGon, 'class="ma"');

        $this->assertSame(3, substr_count($hienSan, 'class="ma"'));
        $this->assertGreaterThan(0, $conLai);
        $this->assertStringContainsString('Xem tất cả '.($conLai + 3).' cửa hàng', $thuGon);
    }

    public function test_khong_lo_so_ton(): void
    {
        $this->coDuLieu();
        DB::table('ton_kho')->where('so_luong', '>', 0)->update(['so_luong' => 7777]);

        $this->get(route('home'))->assertOk()->assertDontSee('7777')->assertDontSee('7.777');
    }

    public function test_chua_co_du_lieu_hoac_het_hang_van_mo_duoc(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Chưa có hàng giao được đến phường Cầu Giấy');

        $this->coDuLieu();
        DB::table('ton_kho')->update(['so_luong' => 0]);

        $this->get(route('home'))->assertOk()->assertSee('Chưa có hàng giao được đến phường Cầu Giấy')->assertDontSee('sp__them', false);
    }

    public function test_them_vao_gio_va_chon_bien_the(): void
    {
        $this->coDuLieu();

        $trang = Livewire::test('pages::trang-chu')->call('themVaoGio', 'iphone-17-256gb');
        if ($trang->get('chon') !== '') {
            $trang->assertSee('Chọn phiên bản')->call('themBienThe', $trang->instance()->bienTheDeChon[0]['id']);
        }

        $trang->assertSee(['vào giỏ.', 'Đóng thông báo', 'Xem giỏ hàng'])->assertSeeHtml('setTimeout');
        $this->assertSame(1, GioHang::tongSoLuong());
    }

    public function test_phien_ban_chi_con_ngoai_vung_giao_thi_khoa_trong_hop_chon(): void
    {
        $this->coDuLieu();
        $bienThe = DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('san_pham.duong_dan', 'iphone-17-256gb')->orderBy('bien_the.id')->pluck('bien_the.id');
        $sg = DB::table('org_units')->where('code', 'A11')->value('id');
        $hn = DB::table('org_units')->where('code', '!=', 'A11')->where('latitude', '>', 20)->value('id');
        DB::table('ton_kho')->whereIn('bien_the_id', $bienThe)->delete();
        foreach ([[$bienThe[0], $hn], [$bienThe[1], $sg]] as [$bt, $donVi]) {
            DB::table('ton_kho')->insert(['bien_the_id' => $bt, 'don_vi_id' => $donVi, 'so_luong' => 5]);
        }

        $trang = Livewire::test('pages::trang-chu')->call('themVaoGio', 'iphone-17-256gb')->assertSee('Hết quanh bạn');
        $con = array_column($trang->instance()->bienTheDeChon, 'con', 'id');
        $this->assertTrue($con[$bienThe[0]]);
        $this->assertFalse($con[$bienThe[1]]);

        // Chon theo nhom: dung luong va mau; mau ngoai vung giao thi khoa dung nut do.
        $trang->assertSeeHtmlInOrder(['Dung lượng', '256GB', '512GB', 'Màu', 'Đen', 'Trắng', 'Hết quanh bạn']);
        [$dungLuong, $mau] = $trang->instance()->hopChon['nhom'];
        $this->assertSame(['256GB' => true, '512GB' => false], array_column($dungLuong['luaChon'], 'con', 'nhan'));
        $this->assertSame([true, false], array_slice(array_column($mau['luaChon'], 'con'), 0, 2));
        // Ma phien ban cua san pham khac thi ve phien ban giao duoc.
        $trang->set('chonBt', 999999);
        $this->assertSame($bienThe[0], $trang->instance()->hopChon['chon']['id']);
    }

    public function test_co_nut_doi_giao_dien_va_doan_ma_dau_trang(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(["const khoa = 'flux.appearance'", '</head>', 'data-giao-dien', 'Theo máy', 'Sáng', 'Tối'], false);
    }

    private function coDuLieu(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }
}
