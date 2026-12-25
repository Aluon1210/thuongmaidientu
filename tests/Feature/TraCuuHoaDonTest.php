<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\TraCuuHoaDon;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Tra cuu hoa don va bao hanh (the QUAY-11, muc 1, 2, 4).
 */
class TraCuuHoaDonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->travelTo('2026-12-24 03:00:00');
    }

    public function test_tra_ba_cach_o_cua_hang_khac_va_khong_co_gia_von(): void
    {
        $don = $this->ban('B01', [[$this->may, 1], [$this->op, 3]]);
        $this->dong($don, $this->may, ['so_seri' => 'IMEI-356789', 'bao_hanh_den' => '2027-12-20']);
        $nguoi = $this->lamViec('thungan.a01@example.com', 'A01');
        $ma = 'DH'.str_pad((string) $don, 6, '0', STR_PAD_LEFT);

        foreach (['0912345678', ' +84 912 345 678 ', $ma, strtolower($ma), 'IMEI-356789'] as $tu) {
            $this->assertSame([$ma], array_column(TraCuuHoaDon::tim($nguoi, $tu)['don'], 'ma'), $tu);
        }

        $kq = TraCuuHoaDon::tim($nguoi, $ma)['don'][0];
        $this->assertSame(['ma', 'ngay_mua', 'cua_hang', 'mon'], array_keys($kq));
        $this->assertSame('20/12/2026 10:00', $kq['ngay_mua']);
        $this->assertSame(['ten' => 'Hàng '.$this->may, 'so_luong' => 1, 'da_tra' => 0, 'so_seri' => 'IMEI-356789', 'bao_hanh_den' => '20/12/2027', 'con_bao_hanh' => true], $kq['mon'][0]);
        $this->assertNull($kq['mon'][1]['con_bao_hanh']);
        $this->assertStringNotContainsString('gia_von', (string) json_encode($kq));
    }

    public function test_go_thieu_o_trong_va_don_chua_hoan_thanh_khong_ra_gi(): void
    {
        $don = $this->ban('A02', [[$this->may, 1]]);
        $this->dong($don, $this->may, ['so_seri' => 'SR-001']);
        $nguoi = $this->lamViec('thungan.a01@example.com', 'A01');
        $ma = 'DH'.str_pad((string) $don, 6, '0', STR_PAD_LEFT);
        $rong = ['don' => [], 'con_nua' => false];

        foreach (['', '   ', '091234567', '09123456789', substr($ma, 0, -1), 'DH'.$don, 'DH'.str_repeat('0', 20), 'SR-00', 'SR-0011', '%', str_repeat('a', 101)] as $tu) {
            $this->assertSame($rong, TraCuuHoaDon::tim($nguoi, $tu), "\"{$tu}\"");
        }

        DB::enableQueryLog();
        TraCuuHoaDon::tim($nguoi, '  ');
        $this->assertSame([], array_filter(DB::getQueryLog(), fn (array $q): bool => str_contains($q['query'], 'don_hang')));

        foreach (['cho_xac_nhan', 'dang_giao', 'giao_that_bai', 'da_huy'] as $trangThai) {
            DB::table('don_hang')->where('id', $don)->update(['trang_thai' => $trangThai]);
            $this->assertSame($rong, TraCuuHoaDon::tim($nguoi, $ma), $trangThai);
        }
    }

    public function test_se_ri_o_hai_don_so_da_tra_va_han_bao_hanh_ngay_cuoi(): void
    {
        $cu = $this->ban('A02', [[$this->op, 3]], '2026-11-01 03:00:00');
        $moi = $this->ban('B01', [[$this->may, 1]]);
        $this->dong($cu, $this->op, ['so_seri' => 'TRUNG-1', 'bao_hanh_den' => '2026-12-23']);
        $this->dong($moi, $this->may, ['so_seri' => 'TRUNG-1', 'bao_hanh_den' => '2026-12-24']);
        // Tra mot trong ba: don tra am, dong tra tro ve dong goc.
        $tra = $this->ban('A02', [[$this->op, -1]], '2026-12-22 03:00:00', ['don_goc_id' => $cu]);
        $this->dong($tra, $this->op, ['dong_goc_id' => DB::table('chi_tiet_don_hang')->where('don_hang_id', $cu)->value('id')]);

        $kq = TraCuuHoaDon::tim($this->lamViec('ql.a01@example.com', 'A01'), 'TRUNG-1')['don'];

        $this->assertSame(['DH'.str_pad((string) $moi, 6, '0', STR_PAD_LEFT), 'DH'.str_pad((string) $cu, 6, '0', STR_PAD_LEFT)], array_column($kq, 'ma'));
        $this->assertTrue($kq[0]['mon'][0]['con_bao_hanh']);
        $this->assertFalse($kq[1]['mon'][0]['con_bao_hanh']);
        $this->assertSame([3, 1], [$kq[1]['mon'][0]['so_luong'], $kq[1]['mon'][0]['da_tra']]);
        // Don tra khong hien thanh hoa don rieng.
        $this->assertCount(2, TraCuuHoaDon::tim($this->lamViec('ql.a01@example.com', 'A01'), '0912345678')['don']);
    }

    public function test_toi_da_nam_muoi_don(): void
    {
        for ($i = 0; $i <= TraCuuHoaDon::TOI_DA; $i++) {
            $this->ban('A02', [[$this->op, 1]]);
        }

        $kq = TraCuuHoaDon::tim($this->lamViec('thungan.a01@example.com', 'A01'), '0912345678');

        $this->assertSame([TraCuuHoaDon::TOI_DA, true], [count($kq['don']), $kq['con_nua']]);
    }

    public function test_thieu_quyen_hoac_da_nghi_thi_bi_tu_choi(): void
    {
        $nghi = $this->lamViec('thungan.a01@example.com', 'A01');
        $nghi->forceFill(['is_active' => false]);
        $nguoi = [$this->lamViec('thukho.a01@example.com', 'A01'), $nghi];
        $tuChoi = 0;

        foreach ($nguoi as $mot) {
            $this->lamViec($mot->email, 'A01');
            try {
                TraCuuHoaDon::tim($mot, '0912345678');
            } catch (AuthorizationException) {
                $tuChoi++;
            }
        }
        // Quan ly A01 chi la thu ngan o A02: van tra duoc.
        $this->assertSame([], TraCuuHoaDon::tim($this->lamViec('ql.a01@example.com', 'A02'), 'khong-co')['don']);
        $this->assertSame(2, $tuChoi);
    }

    /**
     * Don da hoan thanh.
     *
     * @param  list<array{int, int}>  $dong
     * @param  array<string, mixed>  $them
     */
    private function ban(string $ma, array $dong, string $luc = '2026-12-20 03:00:00', array $them = []): int
    {
        $don = $this->don($ma, $dong)->id;
        DB::table('don_hang')->where('id', $don)->update($them + ['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => $luc]);

        return $don;
    }

    /** @param  array<string, mixed>  $doi */
    private function dong(int $don, int $bienThe, array $doi): void
    {
        DB::table('chi_tiet_don_hang')->where(['don_hang_id' => $don, 'bien_the_id' => $bienThe])->update($doi);
    }
}
