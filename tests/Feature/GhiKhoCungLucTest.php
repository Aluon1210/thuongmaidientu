<?php

namespace Tests\Feature;

use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Nhieu tien trinh ghi cung mot dong ton. Chi chay tren MariaDB:
 * $env:DB_CONNECTION='mariadb'; $env:DB_DATABASE='khoinghiep_kiem_thu'; php artisan test --filter=CungLuc
 */
class GhiKhoCungLucTest extends TestCase
{
    use DatabaseMigrations, TaoDonTrucTuyen, TaoPhieuNhapHang;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB: khóa dòng và lỗi ghi cùng lúc không có trên SQLite.');
        }

        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_dong_kho')->delete();
    }

    /**
     * Giu khoa dong ton cho den khi moi tien trinh deu dang cho, roi tha ra cho chung tranh nhau.
     *
     * @param  list<list<int|string>>  $viec
     * @return list<string> ket qua cua tung tien trinh
     */
    private function chayCungLuc(string $ma, int $bienThe, array $viec): array
    {
        $moiTruong = ['DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName()];

        DB::beginTransaction();
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe])->lockForUpdate()->get();

        $tienTrinh = array_map(fn (array $thamSo) => Process::env($moiTruong)->timeout(90)
            ->start([PHP_BINARY, base_path('tests/Concerns/ghi-cung-luc.php'), ...array_map(strval(...), $thamSo)]), $viec);

        foreach ($tienTrinh as $mot) {
            $mot->waitUntil(fn (string $loai, string $ra): bool => str_contains($ra, 'san-sang'));
        }
        sleep(2);
        foreach ($tienTrinh as $mot) {
            $this->assertTrue($mot->running(), 'Tiến trình phải đang chờ khóa: '.$mot->output());
        }
        DB::rollBack();

        return array_map(fn ($mot): string => trim(str_replace('san-sang', '', $mot->wait()->output())), $tienTrinh);
    }

    private function assertTonKhopSoKho(string $ma, int $bienThe, int $tonDau): void
    {
        $tong = (int) DB::table('bien_dong_kho')->where(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe])->sum('so_luong');

        $this->assertSame($tonDau + $tong, $this->ton($ma, $bienThe));
    }

    public function test_tam_don_cung_lay_mot_mon_con_nam_cai(): void
    {
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;
        $viec = array_map(fn (): array => ['xac-nhan', $this->don('A02', [[$this->op, 1]])->id, $nguoi], range(1, 8));

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 5, 'tu-choi' => 3], $dem, implode("\n", $ketQua));
        $this->assertSame(0, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_bam_xac_nhan_hai_lan_chi_tru_ton_mot_lan(): void
    {
        $don = $this->don('A02', [[$this->op, 2]])->id;
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, [['xac-nhan', $don, $nguoi], ['xac-nhan', $don, $nguoi]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Đơn đã được xử lý', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(3, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_hai_quan_ly_cung_duyet_mot_phieu_chi_cong_ton_mot_lan(): void
    {
        $phieu = $this->phieuNhap($this->donVi('A02'), $this->nhanVien('thukho.a01@example.com')->id);
        $viec = array_map(fn (string $email): array => ['duyet', $phieu, $this->nhanVien($email)->id, $this->op], ['ql.mienbac@example.com', 'ql.chuoia@example.com']);

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Phiếu đã được xử lý', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(9, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_hai_nguoi_cung_nhap_ton_dau_ky_chi_mot_lan_duoc_ghi(): void
    {
        $donVi = $this->donVi('A01');
        $nguoi = $this->nhanVien('chu@example.com')->id;

        $ketQua = $this->chayCungLuc('A01', $this->may, array_fill(0, 2, ['nhap-ton', $donVi, $nguoi, $this->may]));
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Có biến thể đã nhập tồn', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(4, $this->ton('A01', $this->may));
        $this->assertTonKhopSoKho('A01', $this->may, 0);
    }
}
