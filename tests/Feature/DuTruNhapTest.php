<?php

namespace Tests\Feature;

use App\Filament\Pages\DuTruNhap as TrangDuTru;
use App\Filament\Resources\PhieuChuyenKho\Pages\CreatePhieuChuyenKho;
use App\Models\PhieuChuyenKho;
use App\Modules\Kho\Support\DuTruNhap;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Du tru nhap hang (KHO-16): cong thuc, hang dang ve, man hinh, lap phieu chuyen kho va pham vi.
 */
class DuTruNhapTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen, TaoPhieuNhapHang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('ton_kho')->delete();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_ban_28_trong_28_ngay_ton_3_dang_ve_2_thi_de_xuat_9_va_muc_20_thi_15(): void
    {
        $this->ton0('A01', $this->may, 3);
        $this->ban('A01', $this->may, 30, 27);
        $this->ban('A01', $this->may, -2, 1);
        // Ngoai 28 ngay, cua hang khac: khong tinh.
        $this->ban('A01', $this->may, 50, 29);
        $this->ban('A02', $this->may, 50, 1);
        $this->chuyen('A01', $this->may, 1, 'dang_chuyen');
        $this->chuyen('A01', $this->may, 40, 'ban_nhap');
        $this->chuyen('A01', $this->may, 40, 'da_nhan');
        $this->nhap('A01', $this->may, 1, 'cho_duyet');
        $this->nhap('A01', $this->may, 40, 'da_huy');

        $this->assertSame(['ban_binh_quan' => 1, 'ton' => 3, 'dang_ve' => 2, 'de_xuat' => 9], $this->dong('A01', $this->may, 28));

        DB::table('ton_kho')->update(['ton_toi_thieu' => 20]);
        $this->assertSame(15, DuTruNhap::cho($this->donVi('A01'))[$this->may]['de_xuat']);
    }

    public function test_hang_khong_ban_va_du_muc_thi_an_va_doc_cai_dat(): void
    {
        $this->ton0('A01', $this->may, 5, 5);
        $this->ton0('A01', $this->op, 0);
        $this->assertSame([], DuTruNhap::cho($this->donVi('A01')));

        // Ban 1 trong 10 ngay, du ban 3 ngay: 0,3 lam tron len 1.
        $caiDat = app(BusinessSettings::class);
        $caiDat->so_ngay_tinh_binh_quan = 10;
        $caiDat->so_ngay_du_ban = 3;
        $caiDat->save();
        $this->ban('A01', $this->op, 1, 1);
        $this->assertSame([$this->op], array_keys(DuTruNhap::cho($this->donVi('A01'))));
        $this->assertSame(1, DuTruNhap::cho($this->donVi('A01'))[$this->op]['de_xuat']);
    }

    public function test_sua_so_roi_lap_phieu_chuyen_kho_dien_san(): void
    {
        $this->ton0('A01', $this->may, 0, 4);
        $this->ton0('A01', $this->op, 0, 9);
        $this->vao('ql.a01@example.com', 'A01');

        $trang = Livewire::test(TrangDuTru::class)->assertSet('donVi', $this->donVi('A01'));
        $this->assertSame([$this->op, $this->may], array_keys($trang->instance()->getTableRecords()->all()));

        $trang->call('updateTableColumnState', 'so_nhap', (string) $this->may, '0')
            ->selectTableRecords([$this->may])
            ->callAction(TestAction::make('lapPhieu')->table()->bulk())
            ->assertNoRedirect();
        $trang->call('updateTableColumnState', 'so_nhap', (string) $this->may, '7')
            ->callAction(TestAction::make('lapPhieu')->table()->bulk())
            ->assertRedirect();

        $gia = Repeater::fake();
        Livewire::withQueryParams(['du_tru' => 1])->test(CreatePhieuChuyenKho::class)
            ->assertSchemaStateSet(['den_don_vi_id' => $this->donVi('A01'), 'dong' => [['bien_the_id' => $this->may, 'so_luong' => 7]]]);
        $gia();
        $this->assertNull(session(TrangDuTru::PHIEN));
        $this->assertSame(0, PhieuChuyenKho::query()->count());
    }

    public function test_quan_ly_cua_hang_khac_va_thu_kho_bi_chan(): void
    {
        $this->ton0('B01', $this->may, 0, 4);
        $this->vao('ql.a01@example.com', 'A01');

        $this->get(TrangDuTru::getUrl(['cua_hang' => $this->donVi('B01')]))->assertForbidden();
        $this->get(TrangDuTru::getUrl(['cua_hang' => $this->donVi('A01')]))->assertOk();
        Livewire::test(TrangDuTru::class)->set('donVi', $this->donVi('B01'))
            ->assertSee('Chọn cửa hàng để xem dự trù');

        $this->vao('thukho.a01@example.com', 'A01');
        $this->get(TrangDuTru::getUrl())->assertForbidden();
    }

    /** @return array<string, mixed> */
    private function dong(string $ma, int $bienThe, int $soNgay): array
    {
        $dong = DuTruNhap::cho($this->donVi($ma))[$bienThe];
        $dong['ban_binh_quan'] = (int) $dong['ban_binh_quan'];

        return $dong;
    }

    private function ton0(string $ma, int $bienThe, int $soLuong, int $toiThieu = 0): void
    {
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe, 'so_luong' => $soLuong, 'gia_von_binh_quan' => 0, 'ton_toi_thieu' => $toiThieu]);
    }

    private function ban(string $ma, int $bienThe, int $soLuong, int $ngayTruoc): void
    {
        $don = $this->don($ma, [[$bienThe, $soLuong]]);
        DB::table('don_hang')->where('id', $don->id)->update(['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()->subDays($ngayTruoc)]);
    }

    private function chuyen(string $den, int $bienThe, int $soLuong, string $trangThai): void
    {
        $id = DB::table('phieu_chuyen_kho')->insertGetId(['tu_don_vi_id' => $this->donVi('A-KHO'), 'den_don_vi_id' => $this->donVi($den),
            'trang_thai' => $trangThai, 'nguoi_tao_id' => $this->nhanVien('chu@example.com')->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('chi_tiet_phieu_chuyen_kho')->insert(['phieu_chuyen_kho_id' => $id, 'bien_the_id' => $bienThe, 'so_luong' => $soLuong]);
    }

    private function nhap(string $ma, int $bienThe, int $soLuong, string $trangThai): void
    {
        $id = $this->phieuNhap($this->donVi($ma), $this->nhanVien('chu@example.com')->id, $trangThai);
        DB::table('chi_tiet_phieu_nhap_hang')->where('phieu_nhap_hang_id', $id)->delete();
        DB::table('chi_tiet_phieu_nhap_hang')->insert(['phieu_nhap_hang_id' => $id, 'bien_the_id' => $bienThe, 'so_luong' => $soLuong, 'gia_nhap' => 1, 'thue_suat' => '10']);
    }

    private function vao(string $email, string $ma): void
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->flushSession();
        $this->actingAs($nguoi);
    }
}
