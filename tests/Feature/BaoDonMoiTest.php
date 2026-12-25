<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Notifications\ThuTinhTrangDon;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Bao cua hang khi co don moi (thay doi OpenSpec man-hinh-don-truc-tuyen).
 */
class BaoDonMoiTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
    }

    public function test_bao_nhan_vien_xu_ly_don_cua_dung_cua_hang_khong_qua_hang_doi(): void
    {
        // Hang doi that khong co tien trinh xu ly: thong bao phai vao co so du lieu ngay.
        Queue::fake();

        $don = $this->datHang();

        // Lan la thu ngan o A02.
        $thongBao = DB::table('notifications')->sole();
        $this->assertSame($this->nhanVien('ql.a01@example.com')->id, (int) $thongBao->notifiable_id);
        $data = (string) $thongBao->data;
        $this->assertStringContainsString('DH'.str_pad((string) $don, 6, '0', STR_PAD_LEFT), $data);
        $this->assertStringContainsString('don-hang\/'.$don, $data);
        // Chi thu cho khach qua hang doi (WEB-06).
        $this->assertSame([ThuTinhTrangDon::class], Queue::pushed(SendQueuedNotifications::class)->map(fn (SendQueuedNotifications $viec): string => $viec->notification::class)->all());
        Queue::assertCount(1);
    }

    public function test_cua_hang_khong_co_nguoi_xu_ly_thi_bao_chu(): void
    {
        DB::table('model_has_roles')->where('org_unit_id', $this->donVi('A02'))->delete();

        $this->datHang();

        $this->assertSame($this->nhanVien('chu@example.com')->id, (int) DB::table('notifications')->sole()->notifiable_id);
    }

    public function test_loi_thong_bao_khong_lam_hong_dat_hang(): void
    {
        Schema::drop('notifications');

        $don = $this->datHang();

        $this->assertDatabaseHas('don_hang', ['id' => $don, 'trang_thai' => 'cho_xac_nhan']);
        // Toa do phuong khach chon, de chuyen don tim cua hang gan khach (WEB-04).
        $this->assertNotNull(DB::table('don_hang')->where('id', $don)->value('vi_do_giao'));
    }

    private function datHang(): int
    {
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');

        return app(DatHang::class)->handle(
            User::factory()->create(),
            [$this->op => 1],
            21.0309,
            105.788,
            ['ten' => 'Khách', 'so_dien_thoai' => '0912345678', 'dia_chi' => '1 Phố Huế'],
            $gia,
        );
    }
}
