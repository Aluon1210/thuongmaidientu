<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CongTacNhanDonTest extends TestCase
{
    use RefreshDatabase;

    protected bool $batNhanDon = false;

    private int $bienThe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->bienThe = (int) DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('san_pham.duong_dan', 'iphone-17-256gb')->orderBy('bien_the.id')->value('bien_the.id');
    }

    public function test_mac_dinh_tat_va_chu_bat_duoc_trong_cai_dat(): void
    {
        $this->assertFalse(BusinessSettings::dangNhanDon());

        $chu = User::query()->where('email', 'chu@example.com')->firstOrFail()->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
        Livewire::actingAs($chu)
            ->test(ManageBusinessSettings::class)
            ->assertSee('Nhận đơn trên trang web')
            ->fillForm(['nhan_don_truc_tuyen' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('true', DB::table('settings')->where('name', 'nhan_don_truc_tuyen')->value('payload'));
    }

    public function test_tat_giua_chung_thi_may_chu_tu_choi_don(): void
    {
        $this->bat(true);
        GioHang::them($this->bienThe);
        NoiGiao::chon(166);
        $gio = Livewire::actingAs(User::factory()->create())->test('pages::gio-hang')
            ->set('ten', 'Nguyễn An')->set('so_dien_thoai', '0912345678')->set('dia_chi', '1 Cầu Giấy');

        $this->bat(false);
        $gio->call('datHang')->assertHasErrors('dat_hang')->assertSee(BusinessSettings::TAM_NGUNG);

        $this->assertSame(0, DB::table('don_hang')->count());
        $this->assertSame([$this->bienThe => 1], GioHang::lay());
    }

    public function test_tat_thi_van_xem_hang_nhung_khong_co_nut_mua(): void
    {
        GioHang::them($this->bienThe);

        foreach ([route('home'), route('cua-hang'), route('san-pham', 'iphone-17-256gb')] as $url) {
            $this->get($url)->assertOk()->assertSee('iPhone 17')
                ->assertDontSee(['Thêm vào giỏ', 'vào giỏ"', 'Mua ngay', 'aria-label="Giỏ hàng', 'Trả tiền khi nhận hàng'], false);
        }
        $this->get(route('gio-hang'))->assertOk()->assertSee(BusinessSettings::TAM_NGUNG)->assertDontSee('wire:submit="datHang"', false);
    }

    public function test_tat_thi_trang_mo_tu_truoc_khong_them_duoc_vao_gio(): void
    {
        Livewire::test('pages::cua-hang')
            ->call('themVaoGio', 'iphone-17-256gb')
            ->assertDontSee('Chọn phiên bản')
            ->call('themBienThe', $this->bienThe)
            ->assertSee(BusinessSettings::TAM_NGUNG);
        Livewire::test('pages::san-pham', ['duongDan' => 'iphone-17-256gb'])->call('muaNgay')->assertNoRedirect();

        $this->assertSame(0, GioHang::tongSoLuong());
    }

    private function bat(bool $co): void
    {
        app(BusinessSettings::class)->fill(['nhan_don_truc_tuyen' => $co])->save();
    }
}
