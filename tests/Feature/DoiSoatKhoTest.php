<?php

namespace Tests\Feature;

use App\Actions\GhiKho;
use App\Models\BienDongKho;
use App\Models\Role;
use App\Models\TonKho;
use App\Support\DoiSoatKho;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

class DoiSoatKhoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        // KHO-05 moi gan quyen cho vai tro mau; o day cap cho Quan ly de kiem.
        foreach (['ViewAny:BienDongKho', 'View:BienDongKho'] as $quyen) {
            Role::findByName('Quản lý', 'web')->givePermissionTo(Permission::findOrCreate($quyen, 'web'));
        }
    }

    /**
     * @return list<array{int, int, int, int}> [don vi, bien the, ton, tong so kho]
     */
    private function lech(string $email, string $ma): array
    {
        return array_values(DoiSoatKho::lech($this->lamViec($email, $ma))->get()
            ->map(fn (TonKho $d): array => [$d->don_vi_id, $d->bien_the_id, $d->so_luong, $d->getAttribute('tong_so_kho')])
            ->all());
    }

    /** Nhap hang dung quy trinh, tra ve bien the chua co ton o don vi do. */
    private function nhapDung(string $ma, int $soLuong): int
    {
        $donVi = $this->donVi($ma);
        $bienThe = (int) DB::table('bien_the')
            ->whereNotIn('id', DB::table('bien_dong_kho')->where('don_vi_id', $donVi)->select('bien_the_id'))
            ->value('id');
        DB::transaction(fn () => app(GhiKho::class)
            ->ghi($donVi, [$bienThe => ['so_luong' => $soLuong, 'gia_von' => 100]], 'phieu_nhap_hang', 1, $this->nhanVien('chu@example.com')));

        return $bienThe;
    }

    private function suaTon(string $ma, int $bienThe, int $soLuong): void
    {
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe])->update(['so_luong' => $soLuong]);
    }

    public function test_du_lieu_di_qua_phieu_thi_khong_lech(): void
    {
        $this->nhapDung('A01', 5);

        $this->assertSame([], $this->lech('chu@example.com', 'DN'));
    }

    public function test_dong_co_y_lam_lech_bi_phat_hien(): void
    {
        $bienThe = $this->nhapDung('A01', 5);
        $this->suaTon('A01', $bienThe, 7);

        $this->assertSame([[$this->donVi('A01'), $bienThe, 7, 5]], $this->lech('chu@example.com', 'DN'));
    }

    public function test_thieu_mot_ben_cung_bi_phat_hien(): void
    {
        $mat = $this->nhapDung('A01', 5);
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $mat])->delete();
        $khongSo = $this->nhapDung('B01', 3);
        DB::table('bien_dong_kho')->where(['don_vi_id' => $this->donVi('B01'), 'bien_the_id' => $khongSo])->delete();
        // Ton 0 khong co so kho la khop.
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A11'), 'bien_the_id' => $mat, 'so_luong' => 0, 'gia_von_binh_quan' => 0]);

        $this->assertEqualsCanonicalizing(
            [[$this->donVi('A01'), $mat, 0, 5], [$this->donVi('B01'), $khongSo, 3, 0]],
            $this->lech('chu@example.com', 'DN'),
        );
    }

    public function test_khong_co_quyen_thi_bi_tu_choi(): void
    {
        foreach (['thukho.a01@example.com', 'thungan.a01@example.com', 'ketoan@example.com'] as $email) {
            $ma = str_contains($email, 'a01') ? 'A01' : 'DN';
            $this->assertThrows(fn () => $this->lech($email, $ma), AuthorizationException::class);
        }
        // Quan ly A01 dang lam thu ngan o A02.
        $this->assertThrows(fn () => $this->lech('ql.a01@example.com', 'A02'), AuthorizationException::class);
    }

    public function test_chi_thay_don_vi_trong_pham_vi(): void
    {
        foreach (['A01', 'B01'] as $ma) {
            $this->suaTon($ma, $this->nhapDung($ma, 5), 9);
        }

        $this->assertSame([$this->donVi('A01')], array_column($this->lech('ql.a01@example.com', 'A01'), 0));
        $this->assertSame([$this->donVi('B01')], array_column($this->lech('ql.chuoib@example.com', 'B'), 0));

        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $cua = fn (string $ma): BienDongKho => BienDongKho::query()->where('don_vi_id', $this->donVi($ma))->firstOrFail();
        $this->assertTrue($quanLy->can('view', $cua('A01')));
        $this->assertFalse($quanLy->can('view', $cua('B01')));
        $this->assertSame([$this->donVi('A01')], BienDongKho::query()->trongPhamVi($quanLy)->distinct()->pluck('don_vi_id')->all());
        $this->assertFalse($quanLy->can('update', $cua('A01')));
        $this->assertFalse($quanLy->can('delete', $cua('A01')));
    }

    public function test_phan_trang_va_so_truy_van_khong_tang_theo_so_dong_lech(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $dem = function () use ($chu): array {
            $query = DoiSoatKho::lech($chu)->with(['donVi', 'bienThe.sanPham']);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $trang = $query->paginate(2);

            return [count(DB::getQueryLog()), $trang->total(), $trang->count()];
        };

        $this->suaTon('A01', $this->nhapDung('A01', 5), 9);
        [$mot] = $dem();
        foreach (['A02', 'A11', 'B01'] as $ma) {
            $this->suaTon($ma, $this->nhapDung($ma, 5), 9);
        }

        $this->assertSame([$mot, 4, 2], $dem());
    }
}
