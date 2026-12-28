<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\EditOrgUnit;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Co "Nhan don truc tuyen" cua cua hang va ban kinh giao. Khach o Cau Giay: A02 gan nhat, roi A01.
 */
class CuaHangNhanDonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->chuanBiHang();
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
    }

    public function test_dat_hang_bo_qua_cua_hang_chua_bat_hoac_chua_den_ngay(): void
    {
        $this->co('A02', ['nhan_don_truc_tuyen' => false]);
        $this->assertSame($this->donVi('A01'), $this->datHang());

        $this->co('A02', ['nhan_don_truc_tuyen' => true, 'nhan_don_tu_ngay' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()]);
        $this->assertSame($this->donVi('A01'), $this->datHang());

        $this->co('A02', ['nhan_don_tu_ngay' => now('Asia/Ho_Chi_Minh')->toDateString()]);
        $this->assertSame($this->donVi('A02'), $this->datHang());
    }

    public function test_chuyen_tay_va_tu_choi_khong_sang_cua_hang_chua_bat(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $chu = $this->lamViec('chu@example.com', 'DN');
        $xuLy = app(XuLyDonHang::class);
        $this->co('A01', ['nhan_don_truc_tuyen' => false]);

        $this->assertNotContains($this->donVi('A01'), array_column($xuLy->cuaHangNhanDuoc($don, $chu), 'id'));
        $this->assertThrows(fn () => $xuLy->chuyen($don, $chu, $this->donVi('A01')), ValidationException::class);

        // B01 o ngoai ban kinh, A01 chua bat: tu choi thi huy.
        $xuLy->tuChoiNhan($don, $chu, 'Bận');
        $this->assertSame('da_huy', $don->refresh()->trang_thai);

        $this->co('A01', ['nhan_don_truc_tuyen' => true]);
        $don = $this->don('A02', [[$this->op, 1]]);
        $xuLy->tuChoiNhan($don, $chu, 'Bận');
        $this->assertSame($this->donVi('A01'), (int) $don->refresh()->don_vi_id);
    }

    public function test_con_hang_tren_web_chi_tinh_cua_hang_da_bat(): void
    {
        $sp = DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('bien_the.id', $this->op)->first(['san_pham.id', 'san_pham.duong_dan']);
        $noiCon = fn (): array => DanhMucWeb::sanPham([(int) $sp->id], DanhMucWeb::khung()['cuaHang'])[0]['kho'];

        foreach (['A01', 'A02', 'B01'] as $ma) {
            $this->co($ma, ['nhan_don_truc_tuyen' => false]);
        }
        $this->assertSame([], $noiCon());
        NoiGiao::chon(166);
        $this->get(route('san-pham', $sp->duong_dan))->assertOk()->assertSee('Tạm hết hàng ở mọi cửa hàng');

        $this->co('A01', ['nhan_don_truc_tuyen' => true]);
        $this->assertSame([$this->donVi('A01')], $noiCon());
    }

    public function test_doi_ban_kinh_trong_cai_dat_ap_dung_ngay(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->assertNotEmpty(app(XuLyDonHang::class)->cuaHangNhanDuoc($don, $chu));

        // A01 cach A02 khoang 6,7 km.
        Livewire::actingAs($chu)->test(ManageBusinessSettings::class)
            ->fillForm(['ban_kinh_giao_km' => 0])->call('save')->assertHasFormErrors(['ban_kinh_giao_km'])
            ->fillForm(['ban_kinh_giao_km' => 3])->call('save')->assertHasNoFormErrors();

        $this->assertSame([], app(XuLyDonHang::class)->cuaHangNhanDuoc($don, $chu));
        $this->assertSame(3, DanhMucWeb::banKinhGiao());
    }

    public function test_chi_cap_tren_bat_duoc(): void
    {
        $this->co('A01', ['nhan_don_truc_tuyen' => false]);
        $a01 = OrgUnit::query()->where('code', 'A01')->firstOrFail();
        $mo = fn (string $email, string $noiLam) => Livewire::actingAs($this->lamViec($email, $noiLam))->test(EditOrgUnit::class, ['record' => $a01->id]);

        // O bi khoa thi Filament khong luu gia tri gui len.
        $mo('ql.a01@example.com', 'A01')->assertFormFieldIsDisabled('nhan_don_truc_tuyen');
        $this->assertFalse($this->nhanVien('ql.a01@example.com')->can('batNhanDonWeb', [OrgUnit::class, $a01]));

        $mo('ql.chuoia@example.com', 'A')->assertFormFieldIsEnabled('nhan_don_truc_tuyen')
            ->fillForm(['nhan_don_truc_tuyen' => true])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($a01->refresh()->nhan_don_truc_tuyen);
        // Luu man Don vi khong duoc lam mat toa do da co.
        $this->assertSame('21.0285, 105.8542', $a01->coordinates);
    }

    /** @param  array<string, mixed>  $gia */
    private function co(string $ma, array $gia): void
    {
        OrgUnit::query()->where('code', $ma)->firstOrFail()->update($gia);
    }

    /** Dat mot op, tra ve cua hang duoc gan. */
    private function datHang(): int
    {
        GioHang::them($this->op);
        NoiGiao::chon(166);
        Livewire::actingAs(User::factory()->create())->test('pages::gio-hang')
            ->set('ten', 'Nguyễn An')->set('so_dien_thoai', '0912345678')->set('dia_chi', '1 Cầu Giấy')
            ->call('datHang')->assertHasNoErrors();

        return (int) DB::table('don_hang')->orderByDesc('id')->value('don_vi_id');
    }
}
