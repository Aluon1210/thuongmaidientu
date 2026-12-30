<?php

namespace Tests\Feature;

use App\Support\TraCuuConHang;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

class TraCuuConHangTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('ton_kho')->delete();
        // Toa do gia dinh: A01 lam goc, A02 gan, B01 xa, A11 chua co toa do.
        foreach (['A01' => [21.00, 105.80], 'A02' => [21.01, 105.80], 'B01' => [10.77, 106.70], 'A11' => [null, null]] as $ma => [$viDo, $kinhDo]) {
            DB::table('org_units')->where('code', $ma)->update(['latitude' => $viDo, 'longitude' => $kinhDo]);
        }
    }

    private function co(string $ma, int $soLuong): void
    {
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $this->may, 'so_luong' => $soLuong, 'gia_von_binh_quan' => 123456]);
    }

    private function ten(string $ma): string
    {
        return DB::table('org_units')->where('code', $ma)->value('name');
    }

    public function test_nhan_vien_chuoi_a_thay_hang_chuoi_b_gan_truoc_va_khong_lo_gia(): void
    {
        foreach (['B01' => 2, 'A11' => 1, 'A02' => 3, 'A01' => 4] as $ma => $so) {
            $this->co($ma, $so);
        }

        $ketQua = TraCuuConHang::noiCon($this->lamViec('thungan.a01@example.com', 'A01'), $this->may);

        $this->assertSame('khoang_cach', $ketQua['xep_theo']);
        $this->assertSame(array_map($this->ten(...), ['A01', 'A02', 'B01', 'A11']), array_column($ketQua['cua_hang'], 'ten'));
        $this->assertSame([4, 3, 2, 1], array_column($ketQua['cua_hang'], 'so_con'));
        $this->assertSame([true, false, false, false], array_column($ketQua['cua_hang'], 'la_noi_dang_lam'));
        $this->assertNull($ketQua['cua_hang'][3]['km']);
        foreach ($ketQua['cua_hang'] as $cuaHang) {
            $this->assertSame(['ten', 'dia_chi', 'dien_thoai', 'so_con', 'km', 'la_noi_dang_lam'], array_keys($cuaHang));
        }
        $this->assertStringNotContainsString('123456', (string) json_encode($ketQua));
    }

    public function test_chi_cua_hang_dang_hoat_dong_con_hang_va_noi_khong_toa_do_xep_theo_ten(): void
    {
        $kho = DB::table('org_units')->where('type', 'warehouse')->value('code');
        foreach (['A02' => 0, 'B01' => 2, 'A01' => 1, 'A11' => 5, $kho => 9] as $ma => $so) {
            $this->co($ma, $so);
        }
        DB::table('org_units')->where('code', 'A11')->update(['is_active' => false]);

        $ketQua = TraCuuConHang::noiCon($this->lamViec('ql.chuoia@example.com', 'A'), $this->may);

        $this->assertSame('ten', $ketQua['xep_theo']);
        $ten = [$this->ten('A01'), $this->ten('B01')];
        sort($ten);
        $this->assertSame($ten, array_column($ketQua['cua_hang'], 'ten'));

        DB::table('ton_kho')->delete();
        $this->assertSame([], TraCuuConHang::noiCon($this->lamViec('thungan.a01@example.com', 'A01'), $this->may)['cua_hang']);
    }

    public function test_tim_theo_ma_vach_ma_hang_ten_va_cau_tra_loi_ro(): void
    {
        $nguoi = $this->lamViec('thungan.a01@example.com', 'A01');
        $bienThe = DB::table('bien_the')->where('id', $this->may)->first();
        DB::table('bien_the')->where('id', $this->may)->update(['ma_vach' => '8930000000017']);

        foreach (['8930000000017', ' '.$bienThe->ma_hang] as $tuKhoa) {
            $this->assertSame([$this->may], array_column(TraCuuConHang::tim($nguoi, $tuKhoa), 'bien_the_id'), $tuKhoa);
        }

        $ten = DB::table('san_pham')->where('id', $bienThe->san_pham_id)->value('ten');
        $this->assertContains($this->may, array_column(TraCuuConHang::tim($nguoi, $ten), 'bien_the_id'));
        $this->assertSame([], TraCuuConHang::tim($nguoi, 'ma-la-khong-co'));
        $this->assertThrows(fn () => TraCuuConHang::tim($nguoi, '   '), ValidationException::class);
        $this->assertThrows(fn () => TraCuuConHang::noiCon($nguoi, 999999), ValidationException::class);

        DB::table('san_pham')->where('id', $bienThe->san_pham_id)->update(['dang_hoat_dong' => false]);
        $this->assertTrue(TraCuuConHang::tim($nguoi, '8930000000017')[0]['ngung_ban']);
        $this->assertThrows(fn () => TraCuuConHang::noiCon($nguoi, $this->may), ValidationException::class, 'ngừng bán');
    }

    public function test_khach_va_nhan_vien_da_khoa_bi_chan(): void
    {
        $khoa = $this->lamViec('thungan.a01@example.com', 'A01');
        $khoa->update(['is_active' => false]);
        $khach = $this->lamViec('thukho.a01@example.com', 'A01');
        $khach->assignments()->delete();

        foreach ([$khoa, $khach] as $nguoi) {
            $this->assertThrows(fn () => TraCuuConHang::tim($nguoi, 'a'), AuthorizationException::class);
            $this->assertThrows(fn () => TraCuuConHang::noiCon($nguoi, $this->may), AuthorizationException::class);
        }
    }

    public function test_so_truy_van_khong_tang_theo_so_cua_hang(): void
    {
        $nguoi = $this->lamViec('thungan.a01@example.com', 'A01');
        $dem = function () use ($nguoi): int {
            $nguoi->unsetRelation('assignments');
            DB::flushQueryLog();
            DB::enableQueryLog();
            TraCuuConHang::noiCon($nguoi, $this->may);

            return count(DB::getQueryLog());
        };

        $this->co('A01', 1);
        $mot = $dem();
        foreach (['A02', 'B01', 'A11'] as $ma) {
            $this->co($ma, 1);
        }

        $this->assertSame($mot, $dem());
    }

    public function test_chi_cua_hang_cung_nuoc_con_dung_o_don_vi_goc_thi_thay_ca(): void
    {
        $this->co('L01', 7);

        $this->assertSame([], TraCuuConHang::noiCon($this->lamViec('thungan.a01@example.com', 'A01'), $this->may)['cua_hang']);
        $this->assertSame([7], array_column(TraCuuConHang::noiCon($this->lamViec('gd.lao@example.com', 'L01'), $this->may)['cua_hang'], 'so_con'));
        $this->assertSame([7], array_column(TraCuuConHang::noiCon($this->lamViec('chu@example.com', 'DN'), $this->may)['cua_hang'], 'so_con'));
    }
}
