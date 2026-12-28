<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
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
 * Thong bao don moi tu xong khi don da co nguoi nhan (the WEB-13).
 */
class ThongBaoDonMoiTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $quanLy;

    private DonHang $don;

    private DonHang $donKhac;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->quanLy = $this->lamViec('ql.a01@example.com', 'A02');
        // Cho du ba nguoi nhan tai A02: them hai nguoi cung vai tro quan ly.
        $vaiTro = $this->quanLy->assignments()->where('org_unit_id', $this->donVi('A01'))->value('role_id');
        foreach (range(1, 2) as $i) {
            User::factory()->create()->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => $vaiTro]);
        }
        $this->don = $this->don('A02', [[$this->op, 1]]);
        $this->donKhac = $this->don('A02', [[$this->op, 1]]);
        XuLyDonHang::baoCuaHang($this->don, 'Đơn mới');
        XuLyDonHang::baoCuaHang($this->donKhac, 'Đơn mới');
        $this->assertSame(3, $this->chuaDoc($this->don));
    }

    public function test_mot_nguoi_xac_nhan_thi_ca_ba_het_thong_bao_chua_doc(): void
    {
        app(XuLyDonHang::class)->xacNhan($this->don, $this->quanLy, $this->quanLy->id);

        $this->assertSame([0, 3], [$this->chuaDoc($this->don), $this->chuaDoc($this->donKhac)]);
    }

    public function test_cua_hang_huy_don_thi_thong_bao_cung_xong(): void
    {
        app(XuLyDonHang::class)->huy($this->don, $this->quanLy, 'Hết hàng');

        $this->assertSame([0, 3], [$this->chuaDoc($this->don), $this->chuaDoc($this->donKhac)]);
    }

    public function test_khach_huy_thi_don_moi_xong_con_tin_khach_huy_van_chua_doc(): void
    {
        $khach = User::factory()->create();
        DB::table('don_hang')->where('id', $this->don->id)->update(['nguoi_tao_id' => $khach->id]);

        app(XuLyDonHang::class)->khachHuy($this->don, $khach);

        $chua = DB::table('notifications')->whereNull('read_at')->where('data->viewData->don_hang_id', $this->don->id)->pluck('data');
        $this->assertCount(3, $chua);
        foreach ($chua as $duLieu) {
            $this->assertStringStartsWith('Khách hủy đơn', json_decode($duLieu)->title);
        }
        $this->assertSame(3, $this->chuaDoc($this->donKhac));
    }

    private function chuaDoc(DonHang $don): int
    {
        return DB::table('notifications')->whereNull('read_at')->where('data->viewData->don_hang_id', $don->id)->count();
    }
}
