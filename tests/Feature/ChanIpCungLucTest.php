<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Hai may cung chan mot dia chi moi (VH-11). Chi chay tren MariaDB:
 * $env:DB_CONNECTION='mariadb'; $env:DB_DATABASE='khoinghiep_kiem_thu'; php artisan test --filter=CungLuc
 */
class ChanIpCungLucTest extends TestCase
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

    public function test_hai_may_cung_chan_mot_dia_chi_thi_mot_lenh_va_may_kia_duoc_bao(): void
    {
        $chu = (int) User::query()->where('email', 'chu@example.com')->value('id');
        $moiTruong = ['DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName(), 'GIAM_SAT_BAT_CHAN' => 'true'];

        // Giu khoa khoang trong de ca hai cung doc "chua co lenh" roi moi ghi.
        DB::beginTransaction();
        DB::table('lenh_chan_ip')->where('ip_dang_chan', '203.0.113.9')->lockForUpdate()->get();
        $tienTrinh = array_map(fn () => Process::env($moiTruong)->timeout(90)
            ->start([PHP_BINARY, base_path('tests/Concerns/ghi-cung-luc.php'), 'chan-ip', '203.0.113.9', (string) $chu]), [1, 2]);
        foreach ($tienTrinh as $mot) {
            $mot->waitUntil(fn (string $loai, string $ra): bool => str_contains($ra, 'san-sang'));
        }
        sleep(2);
        DB::rollBack();
        $ketQua = array_map(fn ($mot): string => trim(str_replace('san-sang', '', $mot->wait()->output())), $tienTrinh);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Địa chỉ này đang bị chặn', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(1, DB::table('lenh_chan_ip')->count());
    }
}
