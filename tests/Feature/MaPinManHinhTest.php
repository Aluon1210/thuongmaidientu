<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh dat ma PIN trong ho so (the QUAY-06 muc 1).
 */
class MaPinManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $quanLy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->quanLy = $this->nhanVien('ql.a01@example.com');
    }

    public function test_quan_ly_dat_roi_doi_pin_va_khong_thay_lai_pin(): void
    {
        $this->actingAs($this->quanLy)->get(route('profile.edit'))->assertOk()->assertSee('Bạn chưa đặt mã PIN.');

        $this->luu('password', '408172')->assertHasNoErrors()->assertSee('Bạn đã đặt mã PIN.')->assertDontSee('408172');
        $this->assertTrue(Hash::check('408172', (string) $this->quanLy->fresh()?->ma_pin));

        $this->luu('password', '903518')->assertHasNoErrors();
        $this->assertTrue(Hash::check('903518', (string) $this->quanLy->fresh()?->ma_pin));
    }

    public function test_nhap_sai_thi_bao_dung_o_xoa_trang_va_khong_luu(): void
    {
        $this->actingAs($this->quanLy);

        $this->luu('sai-mat-khau', '408172')->assertHasErrors('mat_khau');
        $this->luu('password', '111111')->assertHasErrors('ma_pin');
        $this->luu('password', '408172', '408173')->assertHasErrors('ma_pin');

        $this->assertNull($this->quanLy->fresh()?->ma_pin);
    }

    public function test_thu_ngan_khong_thay_va_goi_thang_bi_tu_choi(): void
    {
        $this->actingAs($this->nhanVien('thungan.a01@example.com'));

        $this->get(route('profile.edit'))->assertOk()->assertDontSee('Mã PIN duyệt tại quầy');
        Livewire::test('pages::settings.ma-pin')->assertForbidden();
    }

    public function test_menu_trang_quan_tri_dan_sang_ho_so(): void
    {
        $this->actingAs($this->quanLy)->get('/admin')->assertOk()->assertSee('Hồ sơ của tôi')->assertSee(route('profile.edit'));
    }

    private function luu(string $matKhau, string $pin, ?string $nhapLai = null): Testable
    {
        return Livewire::test('pages::settings.ma-pin')
            ->set('mat_khau', $matKhau)->set('ma_pin', $pin)->set('ma_pin_nhap_lai', $nhapLai ?? $pin)
            ->call('luu')
            ->assertSet('mat_khau', '')->assertSet('ma_pin', '')->assertSet('ma_pin_nhap_lai', '');
    }
}
