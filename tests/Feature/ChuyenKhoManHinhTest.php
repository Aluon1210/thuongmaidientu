<?php

namespace Tests\Feature;

use App\Actions\ChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\Pages\CreatePhieuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\Pages\EditPhieuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\Pages\ListPhieuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\Pages\ViewPhieuChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Filament\Resources\SoKho\Pages\ListSoKho;
use App\Models\PhieuChuyenKho;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh chuyen kho. Quy tac da co o ChuyenKhoTest; day kiem nut, loi theo o va duong di qua giao dien.
 * A-KHO co 10 cai may (gia von 123456), A01 chua co.
 */
class ChuyenKhoManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('ton_kho')->delete();
        DB::table('bien_dong_kho')->delete();
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A-KHO'), 'bien_the_id' => $this->may, 'so_luong' => 10, 'gia_von_binh_quan' => 123456]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function nguoi(string $email, string $ma): void
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->flushSession();
        $this->actingAs($nguoi);
    }

    private function ton(string $ma, int $bienThe): int
    {
        return (int) DB::table('ton_kho')->where('don_vi_id', $this->donVi($ma))->where('bien_the_id', $bienThe)->value('so_luong');
    }

    private function lap(int $soLuong = 3): PhieuChuyenKho
    {
        $this->nguoi('ql.chuoia@example.com', 'A');
        $gia = Repeater::fake();

        Livewire::test(CreatePhieuChuyenKho::class)
            ->fillForm(['tu_don_vi_id' => $this->donVi('A-KHO')])
            ->fillForm(['den_don_vi_id' => $this->donVi('A01'), 'dong' => [['bien_the_id' => $this->may, 'so_luong' => $soLuong]]])
            ->call('create')
            ->assertHasNoFormErrors();
        $gia();

        return PhieuChuyenKho::query()->latest('id')->firstOrFail();
    }

    private function xem(PhieuChuyenKho $phieu)
    {
        return Livewire::test(ViewPhieuChuyenKho::class, ['record' => $phieu->id]);
    }

    public function test_di_het_vong_doi_tren_man_hinh_va_so_kho_mo_duoc_phieu(): void
    {
        $phieu = $this->lap();
        $this->assertSame('ban_nhap', $phieu->trang_thai);
        $this->xem($phieu)
            ->assertActionVisible('gui')->assertActionVisible('huy')->assertActionHidden('duyet')->assertActionHidden('nhan')
            ->assertSee(PhieuChuyenKhoResource::CAU_NHAN_THIEU)
            ->assertDontSee(['123456', '123.456'])
            ->callAction('gui');
        $this->assertChuongBaoNguoiDuyet(app(ChuyenKho::class)->nguoiNhanBao($phieu->refresh()));
        $this->xem($phieu)->assertActionHidden('gui')->assertActionHidden('duyet');

        $this->nguoi('chu@example.com', 'DN');
        $this->xem($phieu)->assertActionVisible('tuChoi')->callAction('duyet');
        $this->assertSame(7, $this->ton('A-KHO', $this->may));
        $this->assertSame(0, $this->ton('A01', $this->may));

        $this->nguoi('thukho.a01@example.com', 'A01');
        $this->xem($phieu)->assertActionHidden('huy')->assertActionVisible('nhan')->callAction('nhan')->assertActionHidden('nhan');
        $this->assertSame('da_nhan', $phieu->refresh()->trang_thai);
        $this->assertSame(3, $this->ton('A01', $this->may));
        Livewire::test(ListSoKho::class)->assertSeeHtml(PhieuChuyenKhoResource::getUrl('view', ['record' => $phieu->id]));
    }

    public function test_loi_cua_may_chu_va_man_hinh_cu(): void
    {
        // Trung dong: loi nam o dung dong.
        $this->nguoi('ql.chuoia@example.com', 'A');
        $gia = Repeater::fake();
        Livewire::test(CreatePhieuChuyenKho::class)
            ->fillForm(['tu_don_vi_id' => $this->donVi('A-KHO')])
            ->fillForm(['den_don_vi_id' => $this->donVi('A01'), 'dong' => [['bien_the_id' => $this->may, 'so_luong' => 1], ['bien_the_id' => $this->may, 'so_luong' => 1]]])
            ->call('create')
            ->assertHasFormErrors(['dong.0.bien_the_id']);
        $gia();
        $this->assertSame(0, PhieuChuyenKho::query()->count());

        // Thieu ton: bao loi, phieu van cho duyet.
        $phieu = $this->lap(99);
        $this->xem($phieu)->callAction('gui');
        $this->nguoi('chu@example.com', 'DN');
        $this->xem($phieu)->callAction('duyet')->assertNotified();
        $this->assertSame('cho_duyet', $phieu->refresh()->trang_thai);

        // Man hinh cu: phieu doi sau khi mo thi khong duyet.
        DB::table('ton_kho')->where('don_vi_id', $this->donVi('A-KHO'))->update(['so_luong' => 200]);
        $trang = $this->xem($phieu);
        DB::table('phieu_chuyen_kho')->where('id', $phieu->id)->update(['updated_at' => now()->addMinute()]);
        $trang->callAction('duyet')->assertNotified('Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.');
        $this->assertSame(200, $this->ton('A-KHO', $this->may));
    }

    /** Mo tu khoi "Het va sap het hang" cua bang tong quan: dien san, nap noi gui con nhieu nhat, luu duoc. */
    public function test_mo_tu_hang_sap_het_thi_dien_san_phieu(): void
    {
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->may, 'so_luong' => 2, 'gia_von_binh_quan' => 123456]);
        $this->nguoi('ql.chuoia@example.com', 'A');
        $gia = Repeater::fake();

        Livewire::withQueryParams(['den' => $this->donVi('A01'), 'hang' => $this->may, 'so' => 4])
            ->test(CreatePhieuChuyenKho::class)
            ->assertSchemaStateSet(['tu_don_vi_id' => $this->donVi('A-KHO'), 'den_don_vi_id' => $this->donVi('A01'), 'dong' => [['bien_the_id' => $this->may, 'so_luong' => 4]]])
            // Doi noi gui van gui toi A01 duoc thi giu noi nhan.
            ->fillForm(['tu_don_vi_id' => $this->donVi('A02')])
            ->assertSchemaStateSet(['den_don_vi_id' => $this->donVi('A01')])
            ->fillForm(['tu_don_vi_id' => $this->donVi('A-KHO')])
            ->call('create')
            ->assertHasNoFormErrors();
        $gia();

        $phieu = PhieuChuyenKho::query()->latest('id')->firstOrFail();
        $this->assertSame([$this->donVi('A-KHO'), $this->donVi('A01')], [$phieu->tu_don_vi_id, $phieu->den_don_vi_id]);
        $this->assertSame(4, (int) $phieu->chiTiet()->sole()->so_luong);

        // Tham so sai thi la phieu trong; chon chinh noi nhan lam noi gui thi bo noi nhan.
        Livewire::withQueryParams(['den' => 'abc', 'hang' => $this->may])->test(CreatePhieuChuyenKho::class)
            ->assertSchemaStateSet(['tu_don_vi_id' => null, 'den_don_vi_id' => null]);
        Livewire::withQueryParams(['den' => $this->donVi('A01'), 'hang' => $this->may])->test(CreatePhieuChuyenKho::class)
            ->fillForm(['tu_don_vi_id' => $this->donVi('A01')])
            ->assertSchemaStateSet(['den_don_vi_id' => null]);
    }

    public function test_noi_nhan_cung_chuoi_va_quyen(): void
    {
        $this->nguoi('thukho.a01@example.com', 'A01');
        $noi = array_keys(PhieuChuyenKhoResource::noiNhan($this->donVi('A01')));
        $this->assertContains($this->donVi('A-KHO'), $noi);
        $this->assertContains($this->donVi('A02'), $noi);
        $this->assertNotContains($this->donVi('A01'), $noi);
        $this->assertNotContains($this->donVi('B01'), $noi);

        $phieu = $this->lap();
        // Chu khong phai nguoi lap: khong sua, khong gui.
        $this->nguoi('chu@example.com', 'DN');
        $this->xem($phieu)->assertActionHidden('gui')->assertActionHidden('edit');
        Livewire::test(EditPhieuChuyenKho::class, ['record' => $phieu->id])
            ->assertRedirect(PhieuChuyenKhoResource::getUrl('view', ['record' => $phieu->id]));

        $this->nguoi('thungan.a01@example.com', 'A01');
        Livewire::test(ListPhieuChuyenKho::class)->assertForbidden();
    }
}
