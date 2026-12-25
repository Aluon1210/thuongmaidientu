<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\GioHang;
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
            ->assertSeeInOrder(['Có sẵn ở cửa hàng gần bạn.', 'Danh mục', 'Có sẵn quanh Cầu Giấy', 'Một giá, mua ở đâu cũng vậy.', 'cửa hàng gần bạn mang đến', 'Chỉ đường'])
            ->assertSee(route('cua-hang', ['nhom' => 'dien-thoai']), false);
    }

    public function test_doi_khu_vuc_thi_cua_hang_gan_doi_va_cac_trang_dung_chung(): void
    {
        $this->coDuLieu();

        $trang = Livewire::test('pages::trang-chu')->set('khuVuc', 'quan-1')->assertSee('Có sẵn quanh Quận 1');

        $coSan = $trang->instance()->coSan;
        $this->assertNotEmpty($coSan);
        $this->assertLessThanOrEqual(8, count($coSan));
        $this->assertSame('A11', $coSan[0]['gan']['ma']);
        $this->assertSame('quan-1', session('khu_vuc'));

        Livewire::test('pages::cua-hang')->assertSet('khuVuc', 'quan-1');
    }

    public function test_khong_lo_so_ton(): void
    {
        $this->coDuLieu();
        DB::table('ton_kho')->where('so_luong', '>', 0)->update(['so_luong' => 7777]);

        $this->get(route('home'))->assertOk()->assertDontSee('7777')->assertDontSee('7.777');
    }

    public function test_chua_co_du_lieu_hoac_khu_vuc_het_hang_van_mo_duoc(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Chưa có hàng giao được đến Cầu Giấy');

        $this->coDuLieu();
        DB::table('ton_kho')->update(['so_luong' => 0]);

        $this->get(route('home'))->assertOk()->assertSee('Chưa có hàng giao được đến Cầu Giấy')->assertDontSee('sp__them', false);
    }

    public function test_them_vao_gio_va_chon_bien_the(): void
    {
        $this->coDuLieu();

        $trang = Livewire::test('pages::trang-chu')->call('themVaoGio', 'iphone-17-256gb');
        if ($trang->get('chon') !== '') {
            $trang->assertSee('Chọn phiên bản')->call('themBienThe', $trang->instance()->bienTheDeChon[0]['id']);
        }

        $trang->assertSee('vào giỏ.');
        $this->assertSame(1, GioHang::tongSoLuong());
    }

    private function coDuLieu(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }
}
