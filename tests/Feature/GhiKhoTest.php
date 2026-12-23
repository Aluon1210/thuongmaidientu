<?php

namespace Tests\Feature;

use App\Actions\GhiKho;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Dung DatabaseMigrations de khong co giao dich boc san: kiem duoc viec GhiKho doi giao dich cua noi goi.
 */
class GhiKhoTest extends TestCase
{
    use DatabaseMigrations, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        // chuanBiHang dung lai ton_kho nhung giu so kho cua du lieu mau.
        DB::table('bien_dong_kho')->delete();
    }

    /**
     * @param  array<int, array{so_luong: int, gia_von?: int}>  $dong
     * @return array<int, int>
     */
    private function ghi(string $ma, array $dong): array
    {
        $donVi = $this->donVi($ma);
        $nguoi = $this->nhanVien('ql.a01@example.com');

        return DB::transaction(fn (): array => app(GhiKho::class)->ghi($donVi, $dong, 'phieu_nhap_hang', 1, $nguoi));
    }

    private function binhQuan(string $ma, int $bienThe): int
    {
        return (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe])->value('gia_von_binh_quan');
    }

    public function test_nhap_tinh_binh_quan_xuat_theo_binh_quan_va_ghi_so_kho(): void
    {
        $this->assertSame([$this->may => 2000], $this->ghi('A02', [$this->may => ['so_luong' => 5, 'gia_von' => 2000]]));
        $this->assertSame([10, 1500], [$this->ton('A02', $this->may), $this->binhQuan('A02', $this->may)]);

        // Xuat khong nhan gia tu ngoai: lay binh quan hien tai.
        $this->assertSame([$this->may => 1500], $this->ghi('A02', [$this->may => ['so_luong' => -4, 'gia_von' => 9]]));
        $this->assertSame([6, 1500], [$this->ton('A02', $this->may), $this->binhQuan('A02', $this->may)]);

        $soKho = DB::table('bien_dong_kho')->where('loai_chung_tu', 'phieu_nhap_hang')->orderBy('id')->get();
        $this->assertSame(
            [[5, 2000, 10], [-4, 1500, 6]],
            $soKho->map(fn (object $d): array => [(int) $d->so_luong, (int) $d->gia_von, (int) $d->ton_sau])->all(),
        );
    }

    public function test_don_vi_chua_co_dong_ton_thi_tao_moi_va_so_kho_khop_ton(): void
    {
        $this->assertSame(0, DB::table('ton_kho')->where('don_vi_id', $this->donVi('A01'))->count());

        $this->ghi('A01', [$this->may => ['so_luong' => 3, 'gia_von' => 700]]);
        $this->ghi('A01', [$this->may => ['so_luong' => -1]]);

        $this->assertSame([2, 700], [$this->ton('A01', $this->may), $this->binhQuan('A01', $this->may)]);
        $this->assertSame(2, (int) DB::table('bien_dong_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->may])->sum('so_luong'));
    }

    public function test_ghi_cho_cua_hang_nay_khong_dung_cua_hang_khac(): void
    {
        $this->ghi('A02', [$this->may => ['so_luong' => -5]]);

        $this->assertSame([0, 5], [$this->ton('A02', $this->may), $this->ton('B01', $this->may)]);
        $this->assertSame(1000, $this->binhQuan('B01', $this->may));
    }

    public function test_dong_sai_thi_khong_dong_nao_duoc_ghi(): void
    {
        $soDongSoKho = DB::table('bien_dong_kho')->count();
        $sai = [
            'xuất quá số còn' => ['so_luong' => -6],
            'số lượng 0' => ['so_luong' => 0],
            'nhập thiếu giá' => ['so_luong' => 1],
            'giá âm' => ['so_luong' => 1, 'gia_von' => -1],
        ];
        // Dong dung dung truoc dong sai theo thu tu khoa.
        [$dau, $sau] = [min($this->may, $this->op), max($this->may, $this->op)];

        foreach ($sai as $ten => $dong) {
            try {
                $this->ghi('A02', [$dau => ['so_luong' => -1], $sau => $dong]);
                $this->fail("Phải từ chối: {$ten}");
            } catch (ValidationException $loi) {
                $this->assertArrayHasKey('dong', $loi->errors(), $ten);
            }
        }

        $this->assertSame([5, 5], [$this->ton('A02', $this->may), $this->ton('A02', $this->op)]);
        $this->assertSame($soDongSoKho, DB::table('bien_dong_kho')->count());
    }

    public function test_ghi_ngoai_giao_dich_bi_tu_choi(): void
    {
        $this->expectException(LogicException::class);

        app(GhiKho::class)->ghi($this->donVi('A02'), [$this->may => ['so_luong' => -1]], 'don_hang', 1, $this->nhanVien('ql.a01@example.com'));
    }

    public function test_so_truy_van_mot_lan_khoa_moi_dong_mot_lan_ghi_va_mot_lan_ghi_so(): void
    {
        $donVi = $this->donVi('A02');
        $nguoi = $this->nhanVien('ql.a01@example.com');
        DB::enableQueryLog();

        DB::transaction(fn () => app(GhiKho::class)->ghi($donVi, [$this->may => ['so_luong' => -1], $this->op => ['so_luong' => -1]], 'don_hang', 1, $nguoi));

        $this->assertCount(4, DB::getQueryLog());
    }
}
