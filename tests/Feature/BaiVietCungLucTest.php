<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\LuuBaiViet;
use App\Modules\NoiDung\Models\BaiViet;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BaiVietCungLucTest extends TestCase
{
    use DatabaseMigrations;

    protected function beforeRefreshingDatabase(): void
    {
        if (! str_ends_with(DB::connection()->getDatabaseName(), '_kiem_thu')) {
            throw new \RuntimeException('Chi duoc tao lai bang trong co so du lieu kiem thu.');
        }
    }

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB để kiểm tra tranh chấp đường dẫn.');
        }
        if (! str_ends_with((string) getenv('DB_DATABASE'), '_kiem_thu')) {
            throw new \RuntimeException('Chi duoc chay trong co so du lieu kiem thu.');
        }
        parent::setUp();
        if (! str_ends_with(DB::connection()->getDatabaseName(), '_kiem_thu')) {
            $this->fail('Chi duoc chay trong co so du lieu kiem thu.');
        }
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    public function test_hai_bai_cung_giu_mot_dia_chi_chi_mot_bai_duoc_luu(): void
    {
        $chu = User::query()->where('email', 'chu@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'DN')->sole());
        $ids = [];
        foreach (['bai-mot', 'bai-hai'] as $slug) {
            $ids[] = app(LuuBaiViet::class)->handle(null, ['tieu_de' => $slug, 'duong_dan' => $slug, 'loai' => 'bai_viet', 'trang_thai' => 'ban_nhap'], $chu)->id;
        }
        DB::beginTransaction();
        BaiViet::query()->whereIn('id', $ids)->lockForUpdate()->get();
        $processes = array_map(fn ($id) => Process::env([
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName(),
        ])->timeout(45)->start([PHP_BINARY, base_path('tests/Concerns/luu-bai-cung-luc.php'), (string) $id]), $ids);
        foreach ($processes as $process) {
            $process->waitUntil(fn ($type, $output): bool => str_contains($output, 'san-sang'));
            $this->assertTrue($process->running());
        }
        DB::rollBack();
        $results = array_map(fn ($process) => trim(str_replace('san-sang', '', $process->wait()->output())), $processes);
        sort($results);
        $this->assertSame(['tu-choi', 'xong'], $results);
        $this->assertDatabaseCount('bai_viet', 2);
        $this->assertDatabaseCount('seo', 1);
        $this->assertSame(1, DB::table('duong_dan_bai_viet')->where('duong_dan', 'dia-chi-cung-chon')->count());
        $this->assertSame(1, BaiViet::query()->where('duong_dan', 'dia-chi-cung-chon')->count());
    }
}
