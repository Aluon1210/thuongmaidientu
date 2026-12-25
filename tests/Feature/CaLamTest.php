<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Mo ca, dong ca va chan ban khi chua mo ca (the QUAY-01).
 */
class CaLamTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    public function test_mo_ca_dong_ca_va_chi_mot_ca_dang_mo_tren_moi_cua_hang(): void
    {
        // ql.a01 la Quan ly A01 va Thu ngan A02.
        $nguoi = $this->lamViec('ql.a01@example.com', 'A01');
        $this->actingAs($nguoi);

        $ca = $this->ca()->mo($nguoi, '500000');

        $this->assertSame([$this->donVi('A01'), $nguoi->id, 500_000, null], [$ca->don_vi_id, $ca->thu_ngan_id, $ca->tien_dau_ca, $ca->dong_luc]);
        $this->assertLoi('ca', fn () => $this->ca()->mo($nguoi, 0));
        $this->assertLoi('ca', fn () => $this->ca()->mo($this->lamViec('ql.a01@example.com', 'A02'), 0));
        $this->assertSame(1, CaLam::query()->count());

        // Dong duoc khi dang lam o cua hang khac, roi mo ca moi o do.
        $this->travel(8)->hours();
        $sangA02 = $this->lamViec('ql.a01@example.com', 'A02');
        $this->assertNotNull($this->ca()->dong($sangA02, $ca->id, 0)->dong_luc);
        $this->assertLoi('ca', fn () => $this->ca()->dong($sangA02, $ca->id, 0));
        $this->assertNull($this->ca()->dangMo($sangA02));
        $this->assertSame($this->donVi('A02'), $this->ca()->mo($sangA02, 0)->don_vi_id);
    }

    public function test_khong_mo_duoc_ca_o_noi_khong_duoc_phan_cong_hoac_khong_co_quyen(): void
    {
        $biTuChoi = [
            'khong duoc phan cong o A02' => ['thungan.a01@example.com', 'A02'],
            'thu kho khong duoc ban' => ['thukho.a01@example.com', 'A01'],
            'quan ly mien khong dung o cua hang' => ['ql.mienbac@example.com', 'A-MB'],
            'chu o goc, khong phai cua hang' => ['chu@example.com', 'DN'],
        ];

        foreach ($biTuChoi as $moTa => [$email, $ma]) {
            try {
                $this->ca()->mo($this->lamViec($email, $ma), 0);
                $this->fail($moTa);
            } catch (AuthorizationException) {
            }
        }

        DB::table('org_units')->where('code', 'A01')->update(['is_active' => false]);
        $this->expectException(AuthorizationException::class);
        $this->ca()->mo($this->lamViec('thungan.a01@example.com', 'A01'), 0);
    }

    public function test_tien_dau_ca_sai_va_dong_ca_nguoi_khac(): void
    {
        $nguoi = $this->lamViec('thungan.a01@example.com', 'A01');

        foreach ([-1, '1.5', '', null, 1_000_000_001] as $tien) {
            $this->assertLoi('tien_dau_ca', fn () => $this->ca()->mo($nguoi, $tien));
        }
        $this->assertSame(0, CaLam::query()->count());

        $ca = $this->ca()->mo($nguoi, 0);
        $this->expectException(AuthorizationException::class);
        $this->ca()->dong($this->lamViec('ql.a01@example.com', 'A01'), $ca->id, 0);
    }

    public function test_chua_mo_ca_hoac_ca_o_cua_hang_khac_thi_khong_ban_duoc(): void
    {
        $nguoi = $this->lamViec('ql.a01@example.com', 'A01');
        $ban = fn (User $nguoi): CaLam => DB::transaction(fn (): CaLam => $this->ca()->caDeBan($nguoi));

        $this->assertLoi('ca', fn () => $ban($nguoi));

        $ca = $this->ca()->mo($nguoi, 0);
        $this->assertSame($ca->id, $ban($nguoi)->id);
        $this->assertLoi('ca', fn () => $ban($this->lamViec('ql.a01@example.com', 'A02')));

        $nguoi = $this->lamViec('ql.a01@example.com', 'A01');
        $this->ca()->dong($nguoi, $ca->id, 0);
        $this->assertLoi('ca', fn () => $ban($nguoi));
    }

    private function ca(): CaLamViec
    {
        return app(CaLamViec::class);
    }

    private function assertLoi(string $o, callable $viec): void
    {
        try {
            $viec();
            $this->fail("Phải báo lỗi ở {$o}.");
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($o, $loi->errors());
        }
    }
}
