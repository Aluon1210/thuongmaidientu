<?php

namespace Tests\Feature;

use App\Actions\ChuyenKho;
use App\Actions\KiemKe;
use App\Actions\NhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\ViewPhieuNhapHang;
use App\Models\NhaCungCap;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hang da ve ma phieu nhap, phieu chuyen chua xong thi kiem ke khong duoc cong hai lan.
 * A02 va B01 co 5 cai may (gia von 1000) va 5 cai op.
 */
class KiemKeHangChuaVaoSoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_dong_kho')->delete();
    }

    private function chu(): User
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->actingAs($chu);

        return $chu;
    }

    private function phieuNhap(int $them = 10): int
    {
        return app(NhapHang::class)->luu($this->chu(), [
            'don_vi_id' => $this->donVi('A02'),
            'nha_cung_cap_id' => NhaCungCap::query()->firstOrCreate(['ten' => 'NCC thu'])->id,
            'dong' => [['bien_the_id' => $this->may, 'so_luong' => $them, 'gia_nhap' => 1000]],
        ])->id;
    }

    private function phieuChuyenDangDi(): int
    {
        $chuyen = app(ChuyenKho::class);
        $id = $chuyen->luu($this->chu(), [
            'tu_don_vi_id' => $this->donVi('B01'), 'den_don_vi_id' => $this->donVi('A02'),
            'dong' => [['bien_the_id' => $this->may, 'so_luong' => 3]],
        ])->id;
        $chuyen->gui($this->chu(), $id);
        $chuyen->duyet($this->chu(), $id);

        return $id;
    }

    private function phieuKiem(): int
    {
        return app(KiemKe::class)->batDau($this->chu(), $this->donVi('A02'))->id;
    }

    private function biChan(callable $viec, string $ten): void
    {
        try {
            $viec();
            $this->fail('Phai bi chan.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($ten, $e->getMessage());
        }
    }

    private function assertTon(int $so): void
    {
        $this->assertSame($so, $this->ton('A02', $this->may));
        $this->assertSame($so - 5, (int) DB::table('bien_dong_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->may])->sum('so_luong'));
    }

    public function test_phieu_nhap_con_do_thi_khong_dem_duoc_mat_hang_do(): void
    {
        $nhap = $this->phieuNhap();
        $kiem = $this->phieuKiem();

        $this->biChan(fn () => app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 15]), "Phiếu nhập #$nhap");
        $this->biChan(fn () => app(KiemKe::class)->congSoDem($this->chu(), $kiem, $this->may), "Phiếu nhập #$nhap");
        // Mat hang khong nam tren phieu nhap van dem binh thuong.
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->op => 5]);

        app(NhapHang::class)->hoanThanh($this->chu(), $nhap);
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 15]);
        app(KiemKe::class)->gui($this->chu(), $kiem);

        $this->assertTon(15);
    }

    public function test_phieu_nhap_lap_sau_khi_dem_thi_chan_gui_va_chan_duyet(): void
    {
        $kiem = $this->phieuKiem();
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 15]);
        $nhap = $this->phieuNhap();

        $this->biChan(fn () => app(KiemKe::class)->gui($this->chu(), $kiem), "Phiếu nhập #$nhap");
        app(NhapHang::class)->huy($this->chu(), $nhap);
        app(KiemKe::class)->gui($this->chu(), $kiem);

        $nhap = $this->phieuNhap();
        $this->biChan(fn () => app(KiemKe::class)->duyet($this->chu(), $kiem), "Phiếu nhập #$nhap");
        $this->assertTon(5);

        app(NhapHang::class)->huy($this->chu(), $nhap);
        app(KiemKe::class)->duyet($this->chu(), $kiem);
        $this->assertTon(15);
    }

    public function test_hang_chuyen_den_chua_nhan_cung_bi_chan(): void
    {
        $chuyen = $this->phieuChuyenDangDi();
        $kiem = $this->phieuKiem();

        $this->biChan(fn () => app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 8]), "Phiếu chuyển #$chuyen");

        app(ChuyenKho::class)->nhan($this->chu(), $chuyen);
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 8]);
        app(KiemKe::class)->gui($this->chu(), $kiem);

        $this->assertTon(8);
    }

    public function test_phieu_nhap_lap_va_hoan_thanh_sau_khi_dem_thi_chan_gui_va_duyet(): void
    {
        $kiem = $this->phieuKiem();
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 15]);
        $nhap = $this->phieuNhap();
        app(NhapHang::class)->hoanThanh($this->chu(), $nhap);

        $this->biChan(fn () => app(KiemKe::class)->gui($this->chu(), $kiem), "Phiếu nhập #$nhap");

        // Go lai dung so do tren man hinh (bo roi ghi) la dem lai.
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => null]);
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 15]);
        app(KiemKe::class)->gui($this->chu(), $kiem);

        $this->assertTon(15);
    }

    public function test_hang_nhan_chuyen_giua_luc_cho_duyet_thi_chan_duyet(): void
    {
        $kiem = $this->phieuKiem();
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 8]);
        app(KiemKe::class)->gui($this->chu(), $kiem);
        $chuyen = $this->phieuChuyenDangDi();
        app(ChuyenKho::class)->nhan($this->chu(), $chuyen);

        $this->biChan(fn () => app(KiemKe::class)->duyet($this->chu(), $kiem), "Phiếu chuyển #$chuyen");
        $this->assertTon(8);

        app(KiemKe::class)->tuChoi($this->chu(), $kiem, 'Dem lai');
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 8]);
        app(KiemKe::class)->gui($this->chu(), $kiem);
        $this->assertTon(8);
    }

    public function test_quet_them_sau_khi_hang_vao_so_khong_xoa_duoc_dau_dem_cu(): void
    {
        $kiem = $this->phieuKiem();
        app(KiemKe::class)->congSoDem($this->chu(), $kiem, $this->may, 5);
        $nhap = $this->phieuNhap();
        app(NhapHang::class)->hoanThanh($this->chu(), $nhap);
        app(KiemKe::class)->congSoDem($this->chu(), $kiem, $this->may);

        $this->biChan(fn () => app(KiemKe::class)->gui($this->chu(), $kiem), "Phiếu nhập #$nhap");
    }

    public function test_nhap_hang_sau_khi_kiem_ke_da_duyet_cong_binh_thuong(): void
    {
        $kiem = $this->phieuKiem();
        app(KiemKe::class)->ghiSoDem($this->chu(), $kiem, [$this->may => 6]);
        app(KiemKe::class)->gui($this->chu(), $kiem);
        app(KiemKe::class)->duyet($this->chu(), $kiem);

        app(NhapHang::class)->hoanThanh($this->chu(), $this->phieuNhap());

        $this->assertTon(16);
    }

    public function test_chi_huy_duoc_phieu_nhap_con_ban_nhap(): void
    {
        $nhap = $this->phieuNhap();
        app(NhapHang::class)->hoanThanh($this->chu(), $nhap);

        $this->biChan(fn () => app(NhapHang::class)->huy($this->chu(), $nhap), 'đã được xử lý');
        $this->assertTon(15);
    }

    public function test_nut_huy_tren_trang_phieu_nhap(): void
    {
        $nhap = $this->phieuNhap();

        Livewire::test(ViewPhieuNhapHang::class, ['record' => $nhap])->callAction('huy')->assertActionHidden('huy');

        $this->assertDatabaseHas('phieu_nhap_hang', ['id' => $nhap, 'trang_thai' => 'da_huy']);
        $this->assertTon(5);
    }
}
