<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\PhieuThuChi;
use App\Modules\BanTaiQuay\Filament\Pages\SoQuyTienMat;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\BanTaiQuay\Support\SoQuy;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * So quy tien mat va phieu thu chi (the QUAY-17).
 */
class SoQuyTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        // 9 gio sang Viet Nam, de cac thao tac sau cung mot ngay.
        $this->travelTo('2026-12-27 02:00:00');
    }

    public function test_mot_ngay_ton_cuoi_khop_voi_ca_va_so_dem(): void
    {
        $ca = $this->moCa(1_000_000);
        $this->thu($ca, 'tien_mat', 2_000_000);
        $this->thu($ca, 'thu_ho', 500_000);
        $this->thu($ca, 'chuyen_khoan', 900_000);
        $ql = $this->quanLy();
        $this->lap($ql, $ca, 'chi', 300_000);
        $this->lap($ql, $ca, 'nop_ve_cong_ty', 1_500_000);

        $this->assertSame(1_700_000, app(CaLamViec::class)->duKien($ca));
        $so = app(SoQuy::class)->ngay($ca->don_vi_id, '2026-12-27');
        $this->assertSame([1_000_000, 2_500_000, 1_800_000, 1_700_000, 900_000], [$so['ton_dau'], $so['thu'], $so['chi'], $so['ton_cuoi'], $so['khong_tien_mat']]);
        $this->assertCount(4, $so['dong']);

        $dong = app(CaLamViec::class)->dong($this->thuNgan(), $ca->id, 1_700_000);
        $this->assertSame(1_700_000, $dong->tien_mat_du_kien);

        // Cung nguoi mo ca sau voi it tien hon: ra mot dong dieu chinh, ton cuoi van la tien trong ket.
        $this->travel(1)->hours();
        $this->moCa(500_000);
        $so = app(SoQuy::class)->ngay($ca->don_vi_id, '2026-12-27');
        $this->assertSame([1_000_000, 500_000, 3_000_000], [$so['ton_dau'], $so['ton_cuoi'], $so['chi']]);

        // Ngay khac: ca dang mo van con tien, khong co dong nao.
        $mai = app(SoQuy::class)->ngay($ca->don_vi_id, '2026-12-28');
        $this->assertSame([500_000, 500_000, []], [$mai['ton_dau'], $mai['ton_cuoi'], $mai['dong']]);
    }

    public function test_phieu_chi_lon_cho_duyet_khong_tru_quy_va_khong_tu_duyet(): void
    {
        $ca = $this->moCa(5_000_000);
        $ql = $this->quanLy();
        $phieu = $this->lap($ql, $ca, 'chi', 1_000_001);

        $this->assertSame('cho_duyet', DB::table('phieu_thu_chi')->value('trang_thai'));
        $this->assertSame(5_000_000, app(CaLamViec::class)->duKien($ca));
        $this->assertBiChan(fn () => app(PhieuThuChi::class)->duyet($ql, $phieu));
        $this->assertBiChan(fn () => app(PhieuThuChi::class)->duyet($this->lamViec('ql.chuoib@example.com', 'B'), $phieu));

        app(PhieuThuChi::class)->duyet($this->lamViec('ql.hanoi@example.com', 'T-HN'), $phieu);
        $this->assertSame(3_999_999, app(CaLamViec::class)->duKien($ca));
        $this->assertLoi('phieu', fn () => app(PhieuThuChi::class)->duyet($this->lamViec('ql.hanoi@example.com', 'T-HN'), $phieu));

        // Muc o Cai dat doi duoc.
        app(BusinessSettings::class)->fill(['phieu_chi_can_duyet' => 100_000])->save();
        $cho = $this->lap($this->quanLy(), $ca, 'chi', 200_000);
        app(CaLamViec::class)->dong($this->thuNgan(), $ca->id, 3_999_999);
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->assertLoi('ca', fn () => app(PhieuThuChi::class)->duyet($chu, $cho));
        app(PhieuThuChi::class)->duyet($chu, $cho, false);
        $this->assertSame('tu_choi', DB::table('phieu_thu_chi')->where('id', $cho)->value('trang_thai'));
    }

    public function test_tu_choi_so_sai_chi_qua_ket_ca_dong_va_bam_hai_lan(): void
    {
        $ca = $this->moCa(100_000);
        $ql = $this->quanLy();

        foreach ([0, -5, '1.5', ''] as $tien) {
            $this->assertLoi('so_tien', fn () => $this->lap($ql, $ca, 'thu', $tien));
        }
        $this->assertLoi('so_tien', fn () => $this->lap($ql, $ca, 'chi', 100_001));
        $this->assertLoi('so_tien', fn () => $this->lap($ql, $ca, 'nop_ve_cong_ty', 100_001));

        $ma = (string) Str::uuid();
        $dau = app(PhieuThuChi::class)->lap($ql, $ca->id, 'chi', 100_000, 'mua nuoc', $ma);
        $this->assertSame($dau, app(PhieuThuChi::class)->lap($ql, $ca->id, 'chi', 100_000, 'mua nuoc', $ma));
        $this->assertSame(1, DB::table('phieu_thu_chi')->count());

        app(CaLamViec::class)->dong($this->thuNgan(), $ca->id, 0);
        $this->assertLoi('ca', fn () => $this->lap($this->quanLy(), $ca, 'thu', 1));
    }

    public function test_thu_ngan_va_quan_ly_noi_khac_bi_chan(): void
    {
        $ca = $this->moCa(100_000);

        $thuNgan = $this->thuNgan();
        $this->assertBiChan(fn () => $this->lap($thuNgan, $ca, 'thu', 1));
        $this->actingAs($this->nhanVien('thungan.a01@example.com'))->get('admin/so-quy')->assertForbidden();

        $khac = $this->lamViec('ql.chuoib@example.com', 'B');
        $this->assertBiChan(fn () => $this->lap($khac, $ca, 'thu', 1));
        $this->flushSession();
        $this->actingAs($this->nhanVien('ql.chuoib@example.com'))->get("admin/so-quy?donVi={$ca->don_vi_id}")->assertForbidden();
        $this->assertSame(0, DB::table('phieu_thu_chi')->count());
    }

    public function test_man_hinh_lap_duyet_va_xuat_excel(): void
    {
        $ca = $this->moCa(5_000_000);
        $this->actingAs($this->quanLy());

        Livewire::test(SoQuyTienMat::class)
            ->assertSet('donVi', (string) $ca->don_vi_id)
            ->callAction('lapThu', ['ca' => $ca->id, 'so_tien' => 200_000, 'ly_do' => 'ban phe lieu'])
            ->assertHasNoActionErrors()
            ->assertSee('ban phe lieu')
            ->assertSee('5.200.000 ₫')
            ->callAction('lapChi', ['ca' => $ca->id, 'so_tien' => 2_000_000, 'ly_do' => 'sua cua'])
            ->assertSee('Chờ duyệt')
            ->callAction('xuat')
            ->assertFileDownloaded('so-quy-2026-12-27-2026-12-27.xlsx');

        $this->actingAs($this->lamViec('ql.hanoi@example.com', 'T-HN'));
        $cho = 'phieu-'.DB::table('phieu_thu_chi')->where('trang_thai', 'cho_duyet')->value('id');
        Livewire::test(SoQuyTienMat::class, ['donVi' => (string) $ca->don_vi_id])
            ->callTableAction('duyet', $cho)
            ->assertNotified('Đã duyệt phiếu.');
        $this->assertSame(3_200_000, app(CaLamViec::class)->duKien($ca));

        // Ke toan chi xem.
        $this->actingAs($this->lamViec('ketoan@example.com', 'DN'));
        Livewire::test(SoQuyTienMat::class, ['donVi' => (string) $ca->don_vi_id])->assertActionHidden('lapThu')->assertOk();
    }

    private function thuNgan(): User
    {
        return $this->lamViec('thungan.a01@example.com', 'A01');
    }

    private function quanLy(): User
    {
        return $this->lamViec('ql.a01@example.com', 'A01');
    }

    private function moCa(int $tien): CaLam
    {
        return app(CaLamViec::class)->mo($this->thuNgan(), $tien);
    }

    private function thu(CaLam $ca, string $hinhThuc, int $tien): void
    {
        $don = DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $ca->don_vi_id, 'tien_hang' => $tien, 'tong_tien' => $tien]);
        app(GhiThanhToan::class)->taiQuay($don, $hinhThuc, $tien, $ca->id, $ca->thu_ngan_id);
    }

    private function lap(User $nguoi, CaLam $ca, string $loai, mixed $tien): int
    {
        return app(PhieuThuChi::class)->lap($nguoi, $ca->id, $loai, $tien, 'ly do', (string) Str::uuid());
    }

    private function assertBiChan(\Closure $viec): void
    {
        try {
            $viec();
            $this->fail('Phai bi chan.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    private function assertLoi(string $o, \Closure $viec): void
    {
        try {
            $viec();
            $this->fail("Phai co loi o {$o}.");
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($o, $loi->errors());
        }
    }
}
