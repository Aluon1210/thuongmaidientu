<?php

namespace Tests\Feature;

use App\Modules\Nen\Actions\NapCayDonVi;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\CongTySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CongTySeederTest extends TestCase
{
    use RefreshDatabase;

    private const TIEU_DE = "ma,ten,loai,thuoc,tinh,dien_thoai,dia_chi,toa_do\n";

    private const GOC = "DN,Công ty Mẫu,doanh_nghiep,,,,,\n";

    private function tepMau(): string
    {
        return database_path('seeders/du-lieu/cong-ty-mau.csv');
    }

    private function nap(string $tep): void
    {
        app()->call([app(CongTySeeder::class), 'run'], ['tep' => $tep]);
    }

    /** @return array<int, array<string, mixed>> */
    private function cay(): array
    {
        return OrgUnit::query()->orderBy('_lft')->get()->toArray();
    }

    public function test_nap_dung_cay_don_vi(): void
    {
        $this->nap($this->tepMau());

        $donVi = OrgUnit::query()->with('parent', 'province')->get()->keyBy('code');
        $cha = $donVi->map(fn (OrgUnit $u): ?string => $u->parent?->code)->all();

        $this->assertEquals([
            'DN' => null, 'VN' => 'DN', 'T-MAU' => 'VN', 'CM' => 'VN', 'CM-V1' => 'CM',
            'CM-CH1' => 'CM-V1', 'CM-CH2' => 'CM', 'CM-KHO' => 'CM',
        ], $cha);
        $this->assertSame('Công ty Mẫu', $donVi['DN']->name);
        $this->assertSame('T-MAU', $donVi['CM-CH1']->province?->code);
        $this->assertSame('10, 106', $donVi['CM-CH1']->coordinates);
        $this->assertSame(0, User::query()->count());
    }

    public function test_chay_lai_khong_doi_gi_va_khong_lam_song_lai_don_vi_da_xoa(): void
    {
        $this->nap($this->tepMau());
        OrgUnit::query()->where('code', 'CM-CH2')->firstOrFail()->update(['name' => 'Tên chủ đã đổi']);
        OrgUnit::query()->where('code', 'CM-KHO')->firstOrFail()->delete();
        $truoc = $this->cay();

        $this->travel(1)->minutes();
        $this->nap($this->tepMau());

        $this->assertSame($truoc, $this->cay());
    }

    public function test_may_chu_that_nap_qua_database_seeder_va_thieu_tep_thi_bo_qua(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->app->useStoragePath($thuMuc = storage_path('framework/testing/vh-03'));
        File::deleteDirectory($thuMuc);
        File::ensureDirectoryExists($thuMuc.'/app');

        $this->app->call([app(DatabaseSeeder::class)->setContainer($this->app), 'run']);
        $this->assertSame(2, OrgUnit::query()->count());

        File::copy($this->tepMau(), $thuMuc.'/app/cong-ty.csv');
        $this->app->call([app(DatabaseSeeder::class)->setContainer($this->app), 'run']);

        $this->assertSame(8, OrgUnit::query()->count());
        $this->assertSame(0, User::query()->count());

        File::deleteDirectory($thuMuc);
    }

    public function test_may_kiem_thu_chay_du_lieu_mau_khong_nap(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, OrgUnit::query()->count());
    }

    public function test_may_phat_trien_bi_tu_choi(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        try {
            $this->nap($this->tepMau());
            $this->fail('Phải từ chối.');
        } catch (RuntimeException $loi) {
            $this->assertStringContainsString('máy chủ thật', $loi->getMessage());
        }

        $this->assertSame(2, OrgUnit::query()->count());
    }

    /** @return array<string, array{string, string}> */
    public static function tepSai(): array
    {
        $chuoi = self::TIEU_DE.self::GOC."C,Chuỗi,chuoi,VN,,,,\n";

        return [
            'sai tiêu đề' => ["ma;ten\n", 'Dòng 1'],
            'thiếu ô' => [$chuoi."S,Cửa hàng,cua_hang,C\n", 'Dòng 4'],
            'thiếu tên' => [$chuoi."S,,cua_hang,C,,,,\n", 'Dòng 4'],
            'mã trùng' => [$chuoi."C,Chuỗi khác,chuoi,VN,,,,\n", 'Dòng 4'],
            'mã dài' => [$chuoi.str_repeat('A', 31).",Kho,kho,C,,,,\n", 'Dòng 4'],
            'loại lạ' => [$chuoi."S,Cửa hàng,quay,C,,,,\n", 'Dòng 4'],
            'đơn vị cha chưa khai' => [$chuoi."S,Cửa hàng,cua_hang,X,,,,\n", 'Dòng 4'],
            'đặt sai cấp' => [$chuoi."S,Chuỗi con,chuoi,C,,,,\n", 'Dòng 4'],
            'tỉnh không phải tỉnh' => [$chuoi."S,Cửa hàng,cua_hang,C,C,,,\n", 'Dòng 4'],
            'tọa độ sai' => [$chuoi."S,Cửa hàng,cua_hang,C,,,,abc\n", 'Dòng 4'],
            'mã nước lạ' => [$chuoi."TL,Thái Lan,quoc_gia,DN,,,,\n", 'Dòng 4'],
            'không phải UTF-8' => [$chuoi."S,C\xF4ng,cua_hang,C,,,,\n", 'Dòng 4'],
            'thiếu doanh nghiệp' => [self::TIEU_DE."C,Chuỗi,chuoi,VN,,,,\n", 'Dòng 2'],
            'không có dữ liệu' => [self::TIEU_DE, 'không có dòng'],
        ];
    }

    #[DataProvider('tepSai')]
    public function test_tep_sai_bao_dong_loi_va_khong_ghi_gi(string $noiDung, string $baoLoi): void
    {
        $tep = tempnam(sys_get_temp_dir(), 'vh03');
        file_put_contents($tep, $noiDung);
        $truoc = $this->cay();

        try {
            app(NapCayDonVi::class)($tep);
            $this->fail('Phải báo lỗi.');
        } catch (RuntimeException $loi) {
            $this->assertStringContainsString($baoLoi, $loi->getMessage());
        } finally {
            unlink($tep);
        }

        $this->assertSame($truoc, $this->cay());
    }
}
