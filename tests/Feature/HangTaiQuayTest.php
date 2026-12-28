<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hang cho man hinh ban tai quay (the QUAY-02, muc 4).
 */
class HangTaiQuayTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => '8930000000017', 'gia_ban' => 120_000]);
    }

    public function test_quet_ma_vach_hoac_ma_hang_tra_gia_va_so_con_cua_cua_hang_dang_lam(): void
    {
        // Ban nhap tren trang web van ban duoc o quay.
        DB::table('san_pham')->update(['trang_thai' => 'ban_nhap']);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');

        $kq = HangTaiQuay::quet($nguoi, " 8930000000017\n");

        $this->assertNull($kq['loi']);
        $this->assertSame([$this->op, 120_000, 5], [$kq['hang']['bien_the_id'] ?? null, $kq['hang']['gia'] ?? null, $kq['hang']['so_con'] ?? null]);
        $this->assertSame(['bien_the_id', 'ten', 'ma_hang', 'ma_vach', 'gia', 'so_con', 'dang_giu'], array_keys($kq['hang'] ?? []));
        $this->assertSame($this->op, HangTaiQuay::quet($nguoi, $kq['hang']['ma_hang'] ?? '')['hang']['bien_the_id'] ?? null);
    }

    public function test_ma_la_hang_chua_chon_ngung_ban_hoac_het_thi_bao_ro(): void
    {
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $loi = function (string $ma) use ($nguoi): string {
            $kq = HangTaiQuay::quet($nguoi, $ma);
            $this->assertNull($kq['hang']);

            return (string) $kq['loi'];
        };

        $this->assertStringContainsString('Không tìm thấy mã', $loi('KHONG-CO'));
        $this->assertStringContainsString('Không tìm thấy mã', $loi('  '));

        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->update(['so_luong' => 0]);
        $this->assertStringContainsString('hết hàng', $loi('8930000000017'));

        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->delete();
        $this->assertStringContainsString('chưa chọn bán', $loi('8930000000017'));

        DB::table('bien_the')->where('id', $this->op)->update(['dang_hoat_dong' => false]);
        $this->assertStringContainsString('ngừng bán', $loi('8930000000017'));
    }

    public function test_tim_theo_ten_chi_co_hang_cua_hang_ban_duoc(): void
    {
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $ten = (string) DB::table('san_pham')->join('bien_the', 'bien_the.san_pham_id', '=', 'san_pham.id')->where('bien_the.id', $this->op)->value('san_pham.ten');
        $co = fn (): array => array_column(HangTaiQuay::timTen($nguoi, $ten), 'bien_the_id');

        $this->assertContains($this->op, $co());
        $this->assertSame([], HangTaiQuay::timTen($nguoi, ''));

        DB::table('ton_kho')->where('don_vi_id', $this->donVi('A02'))->delete();
        $this->assertSame([], $co());
    }

    public function test_gio_lay_gia_moi_tu_may_chu_va_bao_dong_khong_ban_duoc(): void
    {
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $giaMay = (int) DB::table('bien_the')->where('id', $this->may)->value('gia_ban');

        $gio = HangTaiQuay::gio($nguoi, [$this->op => '2', $this->may => 1]);
        $this->assertSame([2 * 120_000 + $giaMay, true], [$gio['tong'], $gio['hop_le']]);

        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 150_000]);
        $gio = HangTaiQuay::gio($nguoi, [$this->op => 6, $this->may => 0, 999_999 => 1]);

        $this->assertFalse($gio['hop_le']);
        $this->assertSame(6 * 150_000, $gio['tong']);
        $this->assertSame([150_000, 6, 5], [$gio['dong'][0]['gia'], $gio['dong'][0]['so_luong'], $gio['dong'][0]['so_con']]);
        $this->assertStringContainsString('chỉ còn 5', (string) $gio['dong'][0]['loi']);
        $this->assertStringContainsString('Số lượng', (string) $gio['dong'][1]['loi']);
        $this->assertSame([null, 'Mặt hàng không còn trong danh mục.'], [$gio['dong'][2]['gia'], $gio['dong'][2]['loi']]);
        $this->assertStringNotContainsString('gia_von', (string) json_encode($gio));
        $this->assertSame(['dong' => [], 'tong' => 0, 'hop_le' => false], HangTaiQuay::gio($nguoi, []));

        $this->expectException(ValidationException::class);
        HangTaiQuay::gio($nguoi, array_fill(1, HangTaiQuay::TOI_DA_DONG + 1, 1));
    }

    public function test_khong_duoc_ban_thi_bi_tu_choi(): void
    {
        $tuChoi = 0;

        foreach ([['thukho.a01@example.com', 'A01'], ['thungan.a01@example.com', 'A02'], ['chu@example.com', 'DN']] as [$email, $ma]) {
            $nguoi = $this->lamViec($email, $ma);

            foreach ([fn () => HangTaiQuay::quet($nguoi, 'x'), fn () => HangTaiQuay::timTen($nguoi, 'x'), fn () => HangTaiQuay::gio($nguoi, [])] as $viec) {
                try {
                    $viec();
                    $this->fail("{$email} o {$ma} khong duoc ban.");
                } catch (AuthorizationException) {
                    $tuChoi++;
                }
            }
        }

        $this->assertSame(9, $tuChoi);
    }
}
