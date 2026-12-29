<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hai nguoi cung nhan mot may, hoac mot nguoi nhan bao hanh trong luc nguoi khac tra hang.
 * Chi chay tren MariaDB: DB_CONNECTION=mariadb DB_DATABASE=khoinghiep_kiem_thu php artisan test --filter=CungLuc
 */
class BaoHanhCungLucTest extends TestCase
{
    use DatabaseMigrations, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB: khóa dòng không có trên SQLite.');
        }

        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
    }

    protected function tearDown(): void
    {
        // Tep tao bang tu choi quay lui khi con phieu.
        if ($this->app !== null) {
            DB::table('phieu_bao_hanh')->delete();
        }

        parent::tearDown();
    }

    public function test_mot_may_chi_vao_mot_viec_khi_thao_tac_cung_luc(): void
    {
        $chu = User::query()->where('email', 'chu@example.com')->firstOrFail();
        $quanLy = User::factory()->create();
        $quanLy->syncAssignments([['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Quản lý')->id]], $chu->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()));
        $quanLy->workAt(OrgUnit::query()->findOrFail($this->donVi('A02')));
        app(CaLamViec::class)->mo($quanLy, 500_000);

        [$don, $dong] = $this->donDaBan($quanLy, 'SN-1');
        $nhan = ['nhan-bao-hanh', $don, $quanLy->id, $this->donVi('A02'), $dong];
        $this->assertSame(1, $this->cungLuc($don, [$nhan, $nhan]));
        $this->assertSame(1, DB::table('phieu_bao_hanh')->count());

        [$don, $dong] = $this->donDaBan($quanLy, 'SN-2');
        $this->assertSame(1, $this->cungLuc($don, [
            ['nhan-bao-hanh', $don, $quanLy->id, $this->donVi('A02'), $dong],
            ['tra-quay', $don, $quanLy->id, $this->donVi('A02'), $dong, 1],
        ]));
        $this->assertSame(1, DB::table('phieu_bao_hanh')->where('chi_tiet_don_hang_id', $dong)->count()
            + DB::table('chi_tiet_don_hang')->where('dong_goc_id', $dong)->count());
    }

    /** @return array{int, int} */
    private function donDaBan(User $nguoi, string $seri): array
    {
        $don = $this->don('A02', [[$this->may, 1]]);
        $dong = (int) $don->chiTiet()->value('id');
        app(XuLyDonHang::class)->xacNhan($don, $nguoi, $nguoi->id);
        app(XuLyDonHang::class)->hoanThanh($don->refresh(), $nguoi, [$dong => $seri]);

        return [$don->id, $dong];
    }

    /**
     * Giu khoa don cho toi khi ca hai tien trinh deu dang cho. Tra ve so tien trinh thanh cong.
     *
     * @param  list<list<int|string>>  $viec
     */
    private function cungLuc(int $don, array $viec): int
    {
        $moiTruong = ['DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName()];
        DB::beginTransaction();
        DB::table('don_hang')->where('id', $don)->lockForUpdate()->get();
        $tienTrinh = array_map(fn (array $thamSo) => Process::env($moiTruong)->timeout(90)
            ->start([PHP_BINARY, base_path('tests/Concerns/ghi-cung-luc.php'), ...array_map('strval', $thamSo)]), $viec);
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
