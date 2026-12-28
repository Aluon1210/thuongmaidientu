<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Hai may cung bam duyet, hoac cung bam da dua tien. Chi chay tren MariaDB:
 * $env:DB_CONNECTION='mariadb'; $env:DB_DATABASE='khoinghiep_kiem_thu'; php artisan test --filter=CungLuc
 */
class HoanTienMatCungLucTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB: khóa dòng không có trên SQLite.');
        }

        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    public function test_duyet_va_chi_hai_lan_cung_luc_thi_chi_mot_lan_duoc(): void
    {
        $thuNgan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thuNgan->workAt($cuaHang = $thuNgan->assignments()->first()->orgUnit);
        app(CaLamViec::class)->mo($thuNgan, 500_000);
        $don = DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $cuaHang->id, 'nguoi_tao_id' => $thuNgan->id, 'tien_hang' => -100_000, 'tong_tien' => -100_000]);
        $khoan = DB::table('thanh_toan')->insertGetId(['don_hang_id' => $don, 'hinh_thuc' => 'tien_mat', 'trang_thai' => 'cho_thanh_toan', 'so_tien' => -100_000]);
        $chu = (int) User::query()->where('email', 'chu@example.com')->value('id');

        $this->assertSame(1, $this->haiLan('duyet-hoan-mat', $khoan, $chu));
        $this->assertSame(1, $this->haiLan('chi-hoan-mat', $khoan, $thuNgan->id, $cuaHang->id));
        $this->assertSame('da_thanh_toan', DB::table('thanh_toan')->value('trang_thai'));
    }

    /** Giu khoa dong cho toi khi ca hai tien trinh deu dang cho. Tra ve so tien trinh thanh cong. */
    private function haiLan(string $viec, int $khoan, int $nguoi, int|string $them = ''): int
    {
        $moiTruong = ['DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName()];
        DB::beginTransaction();
        DB::table('thanh_toan')->where('id', $khoan)->lockForUpdate()->get();
        $tienTrinh = array_map(fn () => Process::env($moiTruong)->timeout(90)
            ->start([PHP_BINARY, base_path('tests/Concerns/ghi-cung-luc.php'), $viec, (string) $khoan, (string) $nguoi, (string) $them]), [1, 2]);
        foreach ($tienTrinh as $mot) {
            $mot->waitUntil(fn (string $loai, string $ra): bool => str_contains($ra, 'san-sang'));
        }
        sleep(2);
        DB::rollBack();
        $ketQua = array_map(fn ($mot): string => trim(str_replace('san-sang', '', $mot->wait()->output())), $tienTrinh);

        $this->assertSame([], array_filter($ketQua, fn (string $k): bool => str_starts_with($k, 'loi:')), implode("\n", $ketQua));

        return count(array_keys($ketQua, 'xong', true));
    }
}
