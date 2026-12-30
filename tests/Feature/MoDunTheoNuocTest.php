<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Actions\LapHoaDon;
use App\Modules\HoaDonVanHanh\Filament\Pages\HoaDonChuaGui;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\KhachHang\Actions\DoiDiem;
use App\Modules\KhachHang\Actions\TichDiem;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Filament\Pages\DoiChieuChuyenKhoan;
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
 * Hoa don dien tu, SePay, diem thanh vien chi chay o Viet Nam (OpenSpec da-quoc-gia, nhom 5).
 * Don o Viet Nam chay nhu cu da co BanTaiQuayTest, DungDiemTaiQuayTest, HoaDonDienTuTest, DoiChieuTienVeTest.
 */
class MoDunTheoNuocTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    private int $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('L01'), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
        // Gia ca hai nuoc (the 3): quay Lao doc gia kip, trang web van doc gia Viet Nam.
        foreach (DB::table('org_units')->whereIn('ma_quoc_gia', ['VN', 'LA'])->pluck('id') as $nuoc) {
            DB::table('gia_ban_theo_nuoc')->updateOrInsert(['bien_the_id' => $this->op, 'quoc_gia_id' => $nuoc], ['gia_ban' => 100_000]);
        }
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => 'KCT']);
        // Thu ngan cua hang L01: them phan cong, du lieu mau chi co giam doc nuoc.
        $this->nhanVien('gd.lao@example.com')->assignments()->create(['org_unit_id' => $this->donVi('L01'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        $this->actingAs($this->thuNgan = $this->lamViec('gd.lao@example.com', 'L01'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $this->khach = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0912345678', 'ten' => 'Khách Quen', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $this->khach, 'so_diem' => 120, 'ly_do' => 'dieu_chinh', 'created_at' => now(), 'updated_at' => now()]);
    }

    /** @param array<string, mixed> $them */
    private function ban(array $them = []): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, $them + [
            'gio' => [$this->op => 2],
            'tong_da_xem' => 200_000,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 200_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            // Khach Viet Nam mua o quay Lao: thu ngan go so kem dau so +84 (the 4).
            'so_dien_thoai' => '+84912345678',
        ]);
    }

    private function biTuChoi(callable $viec, string $o): void
    {
        try {
            $viec();
            $this->fail('Phai bi tu choi');
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($o, $loi->errors());
        }
    }

    public function test_don_o_lao_khong_cong_diem_khong_hoa_don_va_so_du_giu_nguyen(): void
    {
        $don = $this->ban();

        $this->assertSame(0, HoaDonDienTu::query()->count());
        $this->assertSame(0, app(TichDiem::class)->congBu());
        $this->assertSame(120, KhachHang::query()->findOrFail($this->khach)->diem());
        // Tien kip khong duoc cong vao moc hang tinh bang dong.
        $this->assertSame(0, KhachHang::query()->findOrFail($this->khach)->hang()['chiTieu']);
        $this->assertSame(200_000, (int) $don->tong_tien);
    }

    public function test_may_chu_tu_choi_doi_diem_chuyen_khoan_va_nguoi_mua_o_lao(): void
    {
        $this->biTuChoi(fn () => $this->ban(['so_diem' => '10']), 'so_diem');
        $this->biTuChoi(fn () => $this->ban(['khoan_tra' => [['hinh_thuc' => 'chuyen_khoan', 'so_tien' => 200_000]]]), 'khoan_tra');
        $this->biTuChoi(fn () => $this->ban(['nguoi_mua' => ['ten' => 'Công ty A']]), 'nguoi_mua.ten');
        $this->assertSame(0, DonHang::query()->count());

        $don = $this->ban();
        $this->biTuChoi(fn () => DB::transaction(fn () => app(DoiDiem::class)->tru($this->khach, 10, $don->id)), 'so_diem');
        DB::transaction(function () use ($don): void {
            app(DoiChieuTienVe::class)->nhan(200_000, 'TQABCDEFGH', 'FT0001');
            $this->assertSame(0, app(DoiChieuTienVe::class)->ganDon('TQABCDEFGH', 200_000, $don->id));
        });
    }

    public function test_goi_thang_xuat_hoa_don_cho_don_o_lao_thi_khong_gui(): void
    {
        $don = $this->ban();
        $dong = HoaDonDienTu::query()->forceCreate(['don_hang_id' => $don->id, 'loai' => 'goc']);

        $hoaDon = app(LapHoaDon::class)->gui($dong->id);

        $this->assertSame(['bo', LapHoaDon::KHONG_DUNG, null], [$hoaDon->trang_thai, $hoaDon->loi, $hoaDon->so_hoa_don]);
    }

    public function test_man_hinh_quay_o_lao_khong_co_chuyen_khoan_diem_va_nguoi_mua(): void
    {
        Livewire::test(BanHang::class)
            ->call('quet', (string) DB::table('bien_the')->where('id', $this->op)->value('ma_hang'))
            ->set('soDienThoai', '+84912345678')
            ->assertDontSee('Người mua lấy hóa đơn')
            ->assertDontSee('Dùng điểm')
            ->call('themKhoan')
            ->assertSet('khoanKhac.0.hinh_thuc', 'the_ngan_hang')
            ->assertDontSee('value="chuyen_khoan"', false)
            ->call('daNhanTien')
            ->assertSet('ketQua.ok', false);

        $this->assertSame(0, DB::table('tien_ve')->count());
        $this->assertFalse(DoiChieuChuyenKhoan::canAccess());
        $this->assertFalse(HoaDonChuaGui::canAccess());
    }

    public function test_dat_web_tra_qr_vao_cua_hang_lao_bi_tu_choi(): void
    {
        DB::table('org_units')->where('code', 'L01')->update(['nhan_don_truc_tuyen' => true]);
        $caiDat = app(BusinessSettings::class);
        [$caiDat->nhan_tien_ngan_hang, $caiDat->nhan_tien_so_tai_khoan, $caiDat->nhan_tien_chu_tai_khoan] = ['970436', '0123456789', 'CONG TY'];
        $caiDat->save();

        $this->biTuChoi(fn () => app(DatHang::class)->handle($this->nhanVien('gd.lao@example.com'), [$this->op => 1], 17.9757, 102.6331,
            ['ten' => 'Khách', 'so_dien_thoai' => '0912345678', 'dia_chi' => 'Viêng Chăn'], 100_000, traQr: true), 'dat_hang');
        $this->assertSame(0, DonHang::query()->count());
    }
}
