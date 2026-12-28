<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\DoiNguoiBan;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BaoCao\Actions\TinhHoaHong;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Tinh hoa hong khi don hoan thanh (the BC-08).
 */
class TinhHoaHongTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 500_000]);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => 'KCT']);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 100_000);
        $this->quyTac('phan_tram', 500);
    }

    private function quyTac(string $kieu, int $muc): void
    {
        $sanPham = DB::table('bien_the')->where('id', $this->op)->value('san_pham_id');
        DB::table('quy_tac_hoa_hong')->updateOrInsert(
            ['san_pham_id' => $sanPham, 'ap_dung_tu' => '2020-01-01'],
            ['kieu' => $kieu, 'muc' => $muc, 'nguoi_dat_id' => $this->thuNgan->id],
        );
    }

    /** Hai op 500.000, giam 100.000: thuc thu 900.000. */
    private function ban(int $soLuong = 2, int $giam = 100_000): DonHang
    {
        $phaiTra = 500_000 * $soLuong - $giam;

        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => $soLuong], 'tong_da_xem' => $phaiTra, 'giam_gia' => (string) $giam, 'ly_do_giam_gia' => 'Khách quen',
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $phaiTra]], 'nguoi_ban_id' => $this->thuNgan->id,
        ]);
    }

    private function tra(DonHang $don, int $so): DonHang
    {
        return app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->value('id') => $so], 'Khách đổi ý');
    }

    private function tong(string $cot = 'so_tien'): int
    {
        return (int) DB::table('hoa_hong')->sum($cot);
    }

    public function test_tinh_tren_tien_thuc_thu_va_doi_quy_tac_khong_doi_so_cu(): void
    {
        $this->ban();
        $this->assertSame([900_000, 45_000], [$this->tong('co_so'), $this->tong()]);

        $this->quyTac('so_tien', 20_000);
        $this->assertSame(45_000, $this->tong());
        $this->ban();
        $this->assertSame(85_000, $this->tong());
    }

    public function test_tra_mot_nua_tru_mot_nua_vao_thang_tra_va_tra_het_ve_khong(): void
    {
        $this->travelTo('2026-01-31 10:00:00');
        $this->quyTac('phan_tram', 500);
        app(CaLamViec::class)->dong($this->thuNgan, (int) DB::table('ca_lam')->value('id'), 0);
        app(CaLamViec::class)->mo($this->thuNgan, 100_000);
        $don = $this->ban();

        // Qua ngay thi phai dong ca cu, mo ca moi moi tra duoc (quen-dong-ca).
        app(CaLamViec::class)->dong($this->thuNgan, (int) DB::table('ca_lam')->whereNull('dong_luc')->value('id'), 0);
        $this->travelTo('2026-02-02 10:00:00');
        app(CaLamViec::class)->mo($this->thuNgan, 100_000);
        $this->tra($don, 1);
        $dong = DB::table('hoa_hong')->where('loai', 'tra_hang')->sole();
        $this->assertSame([-22_500, -450_000], [(int) $dong->so_tien, (int) $dong->co_so]);
        $this->assertStringStartsWith('2026-02', $dong->ghi_nhan_luc);

        $this->tra($don, 1);
        $this->assertSame([0, 0], [$this->tong('co_so'), $this->tong()]);
    }

    public function test_huy_don_dao_hoa_hong_cung_thang(): void
    {
        $don = $this->ban();
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don->id, 'Nhầm');

        $this->assertSame([0, 0], [$this->tong('co_so'), $this->tong()]);
        $this->assertSame(1, DB::table('hoa_hong')->distinct()->count('ghi_nhan_luc'));
    }

    public function test_doi_nguoi_ban_chuyen_hoa_hong_ca_don_tra(): void
    {
        $don = $this->ban();
        $this->tra($don, 1);
        $moi = $this->nhanVien('thungan.a01@example.com');
        $moi->assignments()->forceCreate(['org_unit_id' => $don->don_vi_id, 'role_id' => DB::table('roles')->where('name', 'Thu ngân')->value('id')]);

        app(DoiNguoiBan::class)->doi($this->nhanVien('chu@example.com')->workAt($don->donVi), $don->id, $moi);

        $this->assertSame([$moi->id], DB::table('hoa_hong')->distinct()->pluck('nguoi_ban_id')->all());
    }

    public function test_tinh_bu_chay_lai_khong_cong_them_ke_ca_don_tra(): void
    {
        $don = $this->ban();
        $this->tra($don, 1);
        DB::table('hoa_hong')->delete();

        $this->artisan('hoa-hong:tinh-bu')->expectsOutput('2 don duoc ghi hoa hong.')->assertSuccessful();
        $this->assertSame(22_500, $this->tong());
        $this->artisan('hoa-hong:tinh-bu')->expectsOutput('0 don duoc ghi hoa hong.');
        DonHoanThanh::dispatch($don->id);
        $this->assertSame(22_500, $this->tong());
    }

    public function test_don_cu_chua_tinh_bu_ma_tra_lan_hai_khong_tru_hai_lan(): void
    {
        $don = $this->ban();
        $this->tra($don, 1);
        DB::table('hoa_hong')->delete();

        $this->tra($don, 1);
        app(TinhHoaHong::class)->tinhBu();

        $this->assertSame([0, 0], [$this->tong('co_so'), $this->tong()]);
    }

    public function test_don_truc_tuyen_khong_co_hoa_hong(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        DB::table('don_hang')->where('id', $don->id)->update(['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now(), 'nguoi_ban_id' => $this->thuNgan->id]);
        DonHoanThanh::dispatch($don->id);
        app(TinhHoaHong::class)->tinhBu();

        $this->assertSame(0, DB::table('hoa_hong')->count());
    }
}
