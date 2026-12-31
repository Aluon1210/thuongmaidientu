<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Chuyen don cho xac nhan sang cua hang khac (the WEB-04). Don dang o A02 (Ha Noi); B01 o Da Nang.
 */
class ChuyenDonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        foreach (['A01', 'B02', 'A-KHO'] as $ma) {
            foreach ([$this->may => 777, $this->op => 555] as $bienThe => $giaVon) {
                DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe, 'so_luong' => 5, 'gia_von_binh_quan' => $giaVon]);
            }
        }
    }

    public function test_danh_sach_chi_gom_cua_hang_du_hang_trong_vung_giao_gan_khach_truoc(): void
    {
        $don = $this->don('A02', [[$this->may, 1], [$this->may, 1], [$this->op, 3]]);
        $chu = $this->lamViec('chu@example.com', 'DN');

        // Don cu khong co toa do: do tu cua hang dang giu (A02). Khong co kho, B01 (xa) va chinh A02.
        $ds = $this->xuLy()->cuaHangNhanDuoc($don, $chu);
        $this->assertSame([$this->donVi('A01'), $this->donVi('B02')], array_column($ds, 'id'));
        $this->assertSame(['id', 'ten', 'km'], array_keys($ds[0]));

        // Khach o Ha Dong thi B02 gan nhat.
        DB::table('don_hang')->where('id', $don->id)->update(['vi_do_giao' => 20.9714, 'kinh_do_giao' => 105.7788]);
        $this->assertSame($this->donVi('B02'), $this->xuLy()->cuaHangNhanDuoc($don, $chu)[0]['id']);

        // Hai dong may cong lai can 2; cua hang chi con 1 thi loai. Cua hang ngung hoat dong cung loai.
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('B02'), 'bien_the_id' => $this->may])->update(['so_luong' => 1]);
        DB::table('org_units')->where('code', 'A01')->update(['is_active' => false]);
        $this->assertSame([], $this->xuLy()->cuaHangNhanDuoc($don, $chu));
    }

    public function test_khong_chuyen_don_sang_cua_hang_nuoc_khac(): void
    {
        // Khach o Vieng Chan: cua hang Lao L01 du hang va o gan, cua hang Viet Nam deu xa.
        DB::table('org_units')->where('code', 'L01')->update(['nhan_don_truc_tuyen' => true]);
        foreach ([$this->may, $this->op] as $bienThe) {
            DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('L01'), 'bien_the_id' => $bienThe, 'so_luong' => 5, 'gia_von_binh_quan' => 1]);
        }
        $don = $this->don('A02', [[$this->may, 1]]);
        DB::table('don_hang')->where('id', $don->id)->update(['vi_do_giao' => 17.9757, 'kinh_do_giao' => 102.6331]);
        $chu = $this->lamViec('chu@example.com', 'DN');

        $this->assertSame([], $this->xuLy()->cuaHangNhanDuoc($don, $chu));
        $this->assertBiTuChoi(fn () => $this->xuLy()->chuyen($don, $chu, $this->donVi('L01')), 'không nhận được đơn', 'chuyen');
        $this->xuLy()->tuChoiNhan($don, $chu, 'Hết hàng');
        $this->assertSame('da_huy', $don->refresh()->trang_thai);
        $this->assertSame($this->donVi('A02'), (int) $don->don_vi_id);
    }

    public function test_don_khong_co_diem_do_thi_khong_co_cua_hang_nao(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        DB::table('org_units')->where('code', 'A02')->update(['latitude' => null, 'longitude' => null]);

        $this->assertSame([], $this->xuLy()->cuaHangNhanDuoc($don, $this->lamViec('chu@example.com', 'DN')));
    }

    public function test_chuyen_xong_ghi_nhat_ky_bao_cua_hang_moi_va_xac_nhan_tru_kho_noi_moi(): void
    {
        $don = $this->don('A02', [[$this->op, 2]]);
        $thuNganA02 = $this->lamViec('ql.a01@example.com', 'A02');
        DB::table('notifications')->delete();

        $this->xuLy()->chuyen($don, $thuNganA02, $this->donVi('A01'));

        $this->assertSame($this->donVi('A01'), (int) $don->refresh()->don_vi_id);
        $this->assertFalse($thuNganA02->can('view', $don));
        $nhatKy = Activity::query()->where('subject_type', 'don_hang')->where('event', 'chuyen_cua_hang')->firstOrFail();
        $this->assertSame([$thuNganA02->id, $this->donVi('A02'), $this->donVi('A01')], [(int) $nhatKy->causer_id, $nhatKy->properties['old']['don_vi_id'], $nhatKy->properties['attributes']['don_vi_id']]);
        $this->assertChuongBaoNguoiDuyet(User::query()->whereIn('email', ['ql.a01@example.com', 'thungan.a01@example.com'])->get());

        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->xuLy()->xacNhan($don, $quanLy, $quanLy->id);

        $this->assertSame([3, 5], [$this->ton('A01', $this->op), $this->ton('A02', $this->op)]);
        $this->assertSame(555, (int) DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->value('gia_von'));
    }

    public function test_tu_choi_noi_khong_nhan_duoc_va_don_khong_con_cho_xac_nhan(): void
    {
        $don = $this->don('A02', [[$this->op, 2]]);
        $chu = $this->lamViec('chu@example.com', 'DN');
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('B02'), 'bien_the_id' => $this->op])->update(['so_luong' => 1]);

        foreach (['A02', 'A-KHO', 'B01', 'B02'] as $ma) {
            $this->assertBiTuChoi(fn () => $this->xuLy()->chuyen($don, $chu, $this->donVi($ma)), 'không nhận được đơn', $ma);
        }
        $this->assertBiTuChoi(fn () => $this->xuLy()->chuyen($don, $chu, 999999), 'không nhận được đơn', 'khong ton tai');

        foreach (['dang_giao', 'hoan_thanh', 'da_huy'] as $trangThai) {
            DB::table('don_hang')->where('id', $don->id)->update(['trang_thai' => $trangThai]);
            $this->assertSame([], $this->xuLy()->cuaHangNhanDuoc($don, $chu), $trangThai);
            $this->assertBiTuChoi(fn () => $this->xuLy()->chuyen($don, $chu, $this->donVi('A01')), 'đã được xử lý', $trangThai);
        }
        $this->assertSame($this->donVi('A02'), (int) $don->refresh()->don_vi_id);
    }

    public function test_nguoi_khong_co_quyen_hoac_ngoai_pham_vi_khong_xem_danh_sach_va_khong_chuyen_duoc(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);

        // Quan ly A01 dang lam o A01 khong xu ly don cua A02.
        foreach ([['thukho.a01@example.com', 'A01'], ['thungan.a01@example.com', 'A01'], ['ql.a01@example.com', 'A01'], ['ql.chuoib@example.com', 'B']] as [$email, $ma]) {
            $nguoi = $this->lamViec($email, $ma);
            foreach ([fn () => $this->xuLy()->cuaHangNhanDuoc($don, $nguoi), fn () => $this->xuLy()->chuyen($don, $nguoi, $this->donVi('A01'))] as $viec) {
                try {
                    $viec();
                    $this->fail("{$email} {$ma} phai bi chan.");
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    public function test_man_hinh_cu_khong_xu_ly_don_da_chuyen_nhung_khach_van_huy_duoc(): void
    {
        $khach = User::factory()->create();
        $don = $this->don('A02', [[$this->op, 1]]);
        DB::table('don_hang')->where('id', $don->id)->update(['nguoi_tao_id' => $khach->id]);
        $cu = DonHang::query()->findOrFail($don->id);
        $tinh = $this->lamViec('ql.hanoi@example.com', 'T-HN');

        $this->xuLy()->chuyen($don, $tinh, $this->donVi('A01'));

        $this->assertBiTuChoi(fn () => $this->xuLy()->huy(clone $cu, $tinh, 'Hết hàng'), 'đã được chuyển', 'huy');
        $this->assertBiTuChoi(fn () => $this->xuLy()->chuyen(clone $cu, $tinh, $this->donVi('B02')), 'đã được chuyển', 'chuyen');

        $this->xuLy()->khachHuy($cu, $khach);
        $this->assertSame('da_huy', $cu->refresh()->trang_thai);
    }

    private function xuLy(): XuLyDonHang
    {
        return app(XuLyDonHang::class);
    }

    private function assertBiTuChoi(callable $viec, string $chua, string $ngu): void
    {
        try {
            $viec();
            $this->fail("Phai tu choi: {$ngu}");
        } catch (ValidationException $loi) {
            $this->assertStringContainsString($chua, $loi->getMessage(), $ngu);
        }
    }
}
