<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Hai tien trinh that su cung luu mot chi tieu cua hang. Chi chay tren MariaDB:
 * $env:DB_CONNECTION='mariadb'; $env:DB_DATABASE='khoinghiep_kiem_thu'; php artisan test --filter=ChiTieuThangCungLucTest
 */
class ChiTieuThangCungLucTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB: khóa dòng và lỗi ghi cùng lúc không có trên SQLite.');
        }

        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    public function test_hai_nguoi_cung_luu_mot_chi_tieu_cua_hang_chi_con_mot_dong(): void
    {
        $donVi = $this->donVi('A01');
        $chu = $this->nhanVien('chu@example.com');
        BaoCaoBanHang::datChiTieuCuaHang($chu->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), OrgUnit::query()->findOrFail($donVi), CarbonImmutable::parse('2026-12-01', 'Asia/Ho_Chi_Minh'), 100);

        $moiTruong = ['DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName()];
        DB::beginTransaction();
        DB::table('chi_tieu_thang')->where('don_vi_id', $donVi)->whereNull('nhan_vien_id')->lockForUpdate()->get();

        $tienTrinh = array_map(fn (int $soTien) => Process::env($moiTruong)->timeout(90)
            ->start([PHP_BINARY, base_path('tests/Concerns/ghi-chi-tieu-cung-luc.php'), (string) $donVi, (string) $chu->id, (string) $soTien]), [200, 300]);

        foreach ($tienTrinh as $mot) {
            $mot->waitUntil(fn (string $loai, string $ra): bool => str_contains($ra, 'san-sang'));
        }
        sleep(2);
        foreach ($tienTrinh as $mot) {
            $this->assertTrue($mot->running(), 'Tiến trình phải đang chờ khóa: '.$mot->output());
        }
        DB::rollBack();

        $ketQua = array_map(fn ($mot): string => trim(str_replace('san-sang', '', $mot->wait()->output())), $tienTrinh);

        $this->assertSame(['xong', 'xong'], $ketQua, implode("\n", $ketQua));
        $this->assertSame(1, DB::table('chi_tieu_thang')->where('don_vi_id', $donVi)->whereNull('nhan_vien_id')->count());
        $this->assertContains((int) DB::table('chi_tieu_thang')->where('don_vi_id', $donVi)->whereNull('nhan_vien_id')->value('so_tien'), [200, 300]);
    }

    private function donVi(string $ma): int
    {
        return (int) OrgUnit::query()->where('code', $ma)->value('id');
    }

    private function nhanVien(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
