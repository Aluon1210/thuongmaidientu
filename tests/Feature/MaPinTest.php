<?php

namespace Tests\Feature;

use App\Actions\MaPin;
use App\Models\OrgUnit;
use App\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Ma PIN duyet tai may (the QUAY-06).
 */
class MaPinTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private const PIN = '408172';

    private const MAT_KHAU = 'mat-khau-kiem-thu';

    private User $quanLy;

    private User $thuNgan;

    private OrgUnit $a01;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->quanLy = $this->nhanVien('ql.a01@example.com');
        $this->quanLy->update(['password' => self::MAT_KHAU]);
        $this->thuNgan = $this->nhanVien('thungan.a01@example.com');
        $this->a01 = OrgUnit::query()->where('code', 'A01')->firstOrFail();
    }

    public function test_quan_ly_dat_pin_bang_mat_khau_va_chi_luu_dang_bam(): void
    {
        app(MaPin::class)->dat($this->quanLy, self::MAT_KHAU, self::PIN);

        $luu = (string) DB::table('users')->where('id', $this->quanLy->id)->value('ma_pin');
        $this->assertNotSame(self::PIN, $luu);
        $this->assertTrue(Hash::check(self::PIN, $luu));
        $this->assertArrayNotHasKey('ma_pin', $this->quanLy->fresh()?->toArray() ?? []);
        $nhatKy = (string) DB::table('activity_log')->get()->toJson();
        $this->assertStringNotContainsString(self::PIN, $nhatKy);
        $this->assertStringNotContainsString($luu, $nhatKy);
    }

    public function test_dat_pin_bi_tu_choi_khi_sai_mat_khau_pin_de_doan_hoac_khong_co_quyen_duyet(): void
    {
        $maPin = app(MaPin::class);

        foreach (['12345', '1234567', '12345a', "408172\n", '111111', '123456', '654321', ''] as $pin) {
            $this->assertStringContainsString('6 chữ số', $this->loi(fn () => $maPin->dat($this->quanLy, self::MAT_KHAU, $pin), 'ma_pin'));
        }
        for ($i = 0; $i < MaPin::SAI_TOI_DA; $i++) {
            $this->assertSame('Mật khẩu không đúng.', $this->loi(fn () => $maPin->dat($this->quanLy, 'sai', self::PIN), 'mat_khau'));
        }
        $this->assertStringContainsString('quá nhiều lần', $this->loi(fn () => $maPin->dat($this->quanLy, self::MAT_KHAU, self::PIN), 'mat_khau'));
        $this->assertNull(DB::table('users')->where('id', $this->quanLy->id)->value('ma_pin'));

        $this->assertFalse($maPin->duocDat($this->thuNgan));
        $this->expectException(AuthorizationException::class);
        $maPin->dat($this->thuNgan, self::MAT_KHAU, self::PIN);
    }

    public function test_sai_pin_va_chua_dat_bao_nhu_nhau_va_sai_nhieu_lan_thi_khoa_theo_cap(): void
    {
        $maPin = app(MaPin::class);
        $chuaDat = $this->loi(fn () => $this->kiem(self::PIN), 'ma_pin');
        $maPin->dat($this->quanLy, self::MAT_KHAU, self::PIN);
        $sai = $this->loi(fn () => $this->kiem('000001'), 'ma_pin');

        $this->assertSame($chuaDat, $sai);
        $this->assertStringNotContainsString('000001', $sai);
        // Nhap dung thi xoa bo dem.
        $this->assertSame($this->quanLy->id, $this->kiem(self::PIN)->id);

        for ($i = 0; $i < MaPin::SAI_TOI_DA; $i++) {
            $this->loi(fn () => $this->kiem('000001'), 'ma_pin');
        }
        $this->assertStringContainsString('quá nhiều lần', $this->loi(fn () => $this->kiem(self::PIN), 'ma_pin'));
        // Thu ngan khac khong bi anh huong.
        $this->assertSame($this->quanLy->id, $this->kiem(self::PIN, thuNgan: $this->nhanVien('thukho.a01@example.com'))->id);

        $this->travel(16)->minutes();
        $this->assertSame($this->quanLy->id, $this->kiem(self::PIN)->id);
    }

    public function test_chi_nguoi_co_quyen_duyet_tai_cua_hang_va_khong_tu_duyet(): void
    {
        $chu = $this->nhanVien('chu@example.com');
        $pin = Hash::make(self::PIN);
        DB::table('users')->update(['ma_pin' => $pin]);
        $tuChoi = fn (int $ai, int $nguoiLap, ?OrgUnit $noi = null): string => $this->loi(
            fn () => app(MaPin::class)->kiem($this->thuNgan, $noi ?? $this->a01, $ai, self::PIN, $nguoiLap), 'nguoi_duyet_id');

        $tuChoi($this->nhanVien('ql.chuoib@example.com')->id, $this->thuNgan->id);
        $tuChoi($this->thuNgan->id, 0);
        $tuChoi(999_999, $this->thuNgan->id);
        // Quan ly A01 chi la thu ngan o A02.
        $tuChoi($this->quanLy->id, $this->thuNgan->id, OrgUnit::query()->where('code', 'A02')->firstOrFail());
        $tuChoi($this->quanLy->id, $this->quanLy->id);
        $this->assertSame($chu->id, $this->kiem(self::PIN, $chu->id, $chu->id)->id);

        $this->quanLy->update(['is_active' => false]);
        $tuChoi($this->quanLy->id, $this->thuNgan->id);
    }

    public function test_danh_sach_nguoi_duyet_chi_co_id_va_ten_cua_nguoi_duyet_duoc(): void
    {
        $ids = fn (int $nguoiLap): array => array_column(app(MaPin::class)->nguoiDuyet($this->a01, $nguoiLap), 'id');
        $id = fn (string $email): int => $this->nhanVien($email)->id;
        $duoc = array_map($id, ['chu@example.com', 'ql.a01@example.com', 'ql.chuoia@example.com', 'ql.hanoi@example.com', 'ql.mienbac@example.com']);

        $this->assertEqualsCanonicalizing($duoc, $ids($this->thuNgan->id));
        $this->assertNotContains($this->quanLy->id, $ids($this->quanLy->id));
        $this->assertSame(['id', 'ten'], array_keys(app(MaPin::class)->nguoiDuyet($this->a01, 0)[0]));
    }

    public function test_lan_sai_van_con_khi_giao_dich_bi_huy(): void
    {
        $thuMuc = storage_path('framework/testing/pin-'.uniqid());
        config(['cache.default' => 'database', 'cache.stores.file.path' => $thuMuc, 'cache.stores.file.lock_path' => $thuMuc]);

        try {
            app(MaPin::class)->dat($this->quanLy, self::MAT_KHAU, self::PIN);

            DB::beginTransaction();
            for ($i = 0; $i < MaPin::SAI_TOI_DA; $i++) {
                $this->loi(fn () => $this->kiem('000001'), 'ma_pin');
            }
            DB::rollBack();

            $this->assertStringContainsString('quá nhiều lần', $this->loi(fn () => $this->kiem(self::PIN), 'ma_pin'));
        } finally {
            File::deleteDirectory($thuMuc);
        }
    }

    private function kiem(string $pin, ?int $nguoiDuyet = null, ?int $nguoiLap = null, ?User $thuNgan = null): User
    {
        $thuNgan ??= $this->thuNgan;

        return app(MaPin::class)->kiem($thuNgan, $this->a01, $nguoiDuyet ?? $this->quanLy->id, $pin, $nguoiLap ?? $thuNgan->id);
    }

    private function loi(callable $viec, string $khoa): string
    {
        try {
            $viec();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($khoa, $e->errors());

            return $e->errors()[$khoa][0];
        }

        $this->fail("Phai bao loi {$khoa}.");
    }
}
