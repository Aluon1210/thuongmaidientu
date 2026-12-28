<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Models\TienVe;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Hai nguoi go cung ma giao dich cung luc. Chi chay tren MariaDB (xem GhiKhoCungLucTest).
 */
class TienVeCungLucTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB: lỗi ghi cùng lúc không có trên SQLite.');
        }

        parent::setUp();
    }

    public function test_hai_nguoi_go_cung_ma_thi_chi_mot_khoan_vao(): void
    {
        $nguoi = User::factory()->create()->id;

        DB::beginTransaction();
        DB::table('users')->where('id', $nguoi)->lockForUpdate()->get();
        $tienTrinh = array_map(fn () => Process::env(['DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName()])->timeout(90)
            ->start([PHP_BINARY, base_path('tests/Concerns/ghi-cung-luc.php'), 'tien-ve', 'FT0001', (string) $nguoi]), [1, 2]);
        foreach ($tienTrinh as $mot) {
            $mot->waitUntil(fn (string $loai, string $ra): bool => str_contains($ra, 'san-sang'));
        }
        sleep(2);
        DB::rollBack();

        $ketQua = array_map(fn ($mot): string => trim(str_replace('san-sang', '', $mot->wait()->output())), $tienTrinh);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Mã giao dịch này đã dùng', $ketQua[0]);
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(1, TienVe::query()->count());
    }
}
