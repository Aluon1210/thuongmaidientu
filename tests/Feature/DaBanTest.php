<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\DuLieuLonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * So "Da ban" tren trang khach va chot an toan cua bo sinh du lieu lon (the VH-06).
 */
class DaBanTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    public function test_da_ban_chi_cong_don_hoan_thanh_va_tru_hang_tra(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $sanPham = fn (int $bienThe): int => (int) DB::table('bien_the')->where('id', $bienThe)->value('san_pham_id');
        $ban = function (array $dong, string $trangThai): int {
            $don = $this->don('A02', $dong)->id;
            DB::table('don_hang')->where('id', $don)->update(['trang_thai' => $trangThai]);

            return $don;
        };
        $ban([[$this->may, 2], [$this->op, 3]], 'hoan_thanh');
        $ban([[$this->op, 4]], 'hoan_thanh');
        $ban([[$this->op, -1]], 'hoan_thanh');
        foreach (['cho_xac_nhan', 'dang_giao', 'giao_that_bai', 'da_huy'] as $trangThai) {
            $ban([[$this->may, 50]], $trangThai);
        }

        $daBan = DanhMucWeb::daBan();

        $this->assertSame([2, 6], [$daBan[$sanPham($this->may)] ?? 0, $daBan[$sanPham($this->op)] ?? 0]);
    }

    public function test_bo_sinh_du_lieu_lon_tu_choi_co_so_du_lieu_that(): void
    {
        foreach ([':memory:', 'khoinghiep_do_tai', 'khoinghiep_kiem_thu'] as $duoc) {
            DuLieuLonSeeder::chiChayTrenCsdlDo($duoc);
        }

        foreach (['khoinghiep', 'khoinghiep_that', 'do_tai'] as $ten) {
            try {
                DuLieuLonSeeder::chiChayTrenCsdlDo($ten);
                $this->fail("Phai tu choi {$ten}.");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);
        DuLieuLonSeeder::chiChayTrenCsdlDo('khoinghiep_do_tai');
    }
}
