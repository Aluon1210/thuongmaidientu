<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\NoiGiao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NoiGiaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_chua_chon_thi_tam_lay_cau_giay_nhung_khong_tinh_la_da_chon(): void
    {
        $this->assertNull(NoiGiao::daChon());
        $this->assertSame('Phường Cầu Giấy', NoiGiao::lay()['ten']);
        Livewire::test('noi-giao', ['gon' => true])->assertSee('Chọn nơi giao')->assertSet('tinh', '')->assertSet('phuong', '');
    }

    public function test_chon_tinh_roi_phuong(): void
    {
        $o = Livewire::test('noi-giao')->assertDontSee('Cầu Giấy (Phường)')
            ->set('tinh', '1')->assertSee('Cầu Giấy (Phường)');
        $this->assertNull(NoiGiao::daChon());

        $o->set('phuong', '166')->assertDispatched('doi-noi-giao');
        $this->assertSame('Phường Cầu Giấy', NoiGiao::daChon()['ten'] ?? null);

        // Doi tinh thi phuong cu bi bo, khong de don di theo noi cu.
        $o->set('tinh', '79')->assertSet('phuong', '');
        $this->assertNull(NoiGiao::daChon());

        $o->set('phuong', 'abc');
        $this->assertNull(NoiGiao::daChon());
    }

    public function test_dung_vi_tri_thi_lay_phuong_gan_nhat_va_khong_luu_vi_tri_that(): void
    {
        Livewire::test('noi-giao')->call('dungViTri', 21.03123, 105.78854)
            ->assertSet('tinh', '1')->assertSet('phuong', '166')
            ->assertSee('Đã chọn nơi gần bạn nhất: Phường Cầu Giấy, Hà Nội')
            ->assertDispatched('doi-noi-giao');

        $this->assertSame(166, session('phuong_giao'));
        $this->assertStringNotContainsString('21.03123', (string) json_encode(session()->all()));
    }

    public function test_vi_tri_ngoai_viet_nam_thi_bao_va_giu_noi_da_chon(): void
    {
        NoiGiao::chon(166);

        Livewire::test('noi-giao')->call('dungViTri', 1.35, 103.8)->assertSee('ngoài Việt Nam')->assertNotDispatched('doi-noi-giao');
        $this->assertSame(166, NoiGiao::daChon()['ma'] ?? null);
    }
}
