<?php

namespace Tests\Feature;

use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\KhachHang\Support\LichSuMua;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Mo hinh, quyen, chan xoa va lich su mua cua khach hang (the KH-01).
 */
class KhachHangTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    /** Khach mua o A01 va B01. */
    private KhachHang $chung;

    /** Khach chi mua o B01. */
    private KhachHang $noiKhac;

    private int $donA;

    private int $donB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->chung = $this->khach('0912345678');
        $this->noiKhac = $this->khach('0987654321');
        $this->donA = $this->mua($this->chung, 'A01');
        $this->donB = $this->mua($this->chung, 'B01');
        $this->mua($this->noiKhac, 'B01');
    }

    public function test_quan_ly_chi_thay_khach_da_co_don_trong_pham_vi(): void
    {
        $chiCoHuy = $this->khach('0900000001');
        $this->mua($chiCoHuy, 'A01', 'da_huy');
        $chuaMua = $this->khach('0900000002');

        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->assertEqualsCanonicalizing([$this->chung->id, $chiCoHuy->id], KhachHang::query()->trongPhamVi($quanLy)->pluck('id')->all());
        foreach (['view', 'update'] as $viec) {
            $this->assertTrue(Gate::forUser($quanLy)->allows($viec, $this->chung), $viec);
            $this->assertFalse(Gate::forUser($quanLy)->allows($viec, $this->noiKhac), $viec);
            $this->assertFalse(Gate::forUser($quanLy)->allows($viec, $chuaMua), $viec);
        }
        $this->assertFalse(Gate::forUser($quanLy)->allows('delete', $this->chung));
        $this->assertFalse(Gate::forUser($quanLy)->allows('create', KhachHang::class));

        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->assertSame(4, KhachHang::query()->trongPhamVi($chu)->count());
        $this->assertTrue(Gate::forUser($chu)->allows('update', $this->noiKhac));
    }

    public function test_vai_tro_khac_khong_co_quyen(): void
    {
        // Quan ly A01 chi la thu ngan o A02.
        foreach ([['thungan.a01@example.com', 'A01'], ['thukho.a01@example.com', 'A01'], ['ketoan@example.com', 'DN'], ['ql.a01@example.com', 'A02']] as [$email, $ma]) {
            $nguoi = $this->lamViec($email, $ma);
            $this->assertFalse(Gate::forUser($nguoi)->allows('viewAny', KhachHang::class), "{$email} {$ma}");
            foreach (['view', 'update', 'delete'] as $viec) {
                $this->assertFalse(Gate::forUser($nguoi)->allows($viec, $this->chung), "{$email} {$viec}");
            }
        }

        $this->expectException(AuthorizationException::class);
        LichSuMua::cua($this->lamViec('thungan.a01@example.com', 'A01'), $this->chung);
    }

    public function test_tim_theo_so_co_khoang_trang_hoac_ma_nuoc(): void
    {
        foreach (['0912345678', ' 0912 345 678 ', '+84 912.345.678', '2345'] as $tu) {
            $this->assertSame([$this->chung->id], KhachHang::query()->timSo($tu)->pluck('id')->all(), $tu);
        }
        $this->assertSame(2, KhachHang::query()->timSo('  ')->count());
        $this->assertSame(0, KhachHang::query()->timSo('%')->count());
        $this->assertSame(0, KhachHang::query()->trongPhamVi($this->lamViec('ql.a01@example.com', 'A01'))->timSo('0987654321')->count());
    }

    public function test_sua_so_chuan_hoa_chan_trung_chan_so_da_xac_minh_va_ghi_nhat_ky(): void
    {
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->actingAs($quanLy);
        $loi = function (string $so): string {
            try {
                $this->chung->refresh()->update(['so_dien_thoai' => $so]);
            } catch (ValidationException $e) {
                return $e->errors()['so_dien_thoai'][0];
            }
            $this->fail("Phai tu choi {$so}.");
        };

        $trung = $loi('+84 987 654 321');
        $this->assertSame('Số điện thoại này đã thuộc một khách khác.', $trung);
        $this->assertStringContainsString('10 chữ số', $loi('12345'));

        $this->chung->refresh()->update(['so_dien_thoai' => '+84 903 111 222']);
        $this->assertSame('0903111222', $this->chung->refresh()->so_dien_thoai);
        $nhatKy = Activity::query()->where('subject_type', 'khach_hang')->where('event', 'updated')->latest('id')->firstOrFail();
        $this->assertSame([$quanLy->id, $this->chung->id], [(int) $nhatKy->causer_id, (int) $nhatKy->subject_id]);
        $this->assertStringContainsString('0912345678', (string) json_encode($nhatKy->attribute_changes ?? $nhatKy->properties));
        $this->assertStringContainsString('0903111222', (string) json_encode($nhatKy->attribute_changes ?? $nhatKy->properties));

        DB::table('khach_hang')->where('id', $this->chung->id)->update(['tai_khoan_id' => $quanLy->id]);
        $this->assertStringContainsString('tài khoản', $loi('0903111333'));
        // So khong doi (chi khac cach viet) va sua ten van duoc.
        $this->chung->refresh()->update(['so_dien_thoai' => '090 3111 222', 'ten' => 'Tên mới']);
        $this->assertSame(['0903111222', 'Tên mới'], [$this->chung->refresh()->so_dien_thoai, $this->chung->ten]);
    }

    public function test_khach_da_co_don_hoac_diem_khong_xoa_duoc(): void
    {
        $this->actingAs($this->lamViec('chu@example.com', 'DN'));

        $this->assertFalse($this->chung->delete());
        $this->assertStringContainsString('đơn hàng', (string) $this->chung->lyDoKhongXoa());

        $coDiem = $this->khach('0900000003');
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $coDiem->id, 'so_diem' => 30, 'ly_do' => 'dieu_chinh']);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $coDiem->id, 'so_diem' => -10, 'ly_do' => 'doi_diem']);
        $this->assertSame(20, $coDiem->diem());
        $this->assertFalse($coDiem->delete());
        $this->assertStringContainsString('điểm', (string) $coDiem->lyDoKhongXoa());

        $trong = $this->khach('0900000004');
        $this->assertTrue($trong->delete());
        $this->assertSame(1, Activity::query()->where(['subject_type' => 'khach_hang', 'subject_id' => $trong->id, 'event' => 'deleted'])->count());
        $this->assertDatabaseHas('khach_hang', ['id' => $this->chung->id]);
    }

    public function test_lich_su_don_noi_khac_khong_co_tien_va_khong_bao_gio_co_gia_von(): void
    {
        DB::table('chi_tiet_don_hang')->where('don_hang_id', $this->donA)->update(['bao_hanh_den' => '2099-01-01']);
        $this->mua($this->chung, 'B01', 'da_huy');
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');

        $kq = LichSuMua::cua($quanLy, $this->chung);
        $theoMa = array_column($kq['don'], null, 'ma');

        $this->assertFalse($kq['con_nua']);
        // Don huy o noi khac khong hien.
        $this->assertCount(2, $theoMa);
        $trong = $theoMa['DH'.str_pad((string) $this->donA, 6, '0', STR_PAD_LEFT)];
        $ngoai = $theoMa['DH'.str_pad((string) $this->donB, 6, '0', STR_PAD_LEFT)];
        $this->assertSame([true, 100_000, 'Hoàn thành'], [$trong['trong_pham_vi'], $trong['tong_tien'], $trong['trang_thai']]);
        $this->assertSame(100_000, $trong['mon'][0]['don_gia']);
        $this->assertSame([false, null, null], [$ngoai['trong_pham_vi'], $ngoai['tong_tien'], $ngoai['trang_thai']]);
        $this->assertArrayNotHasKey('don_gia', $ngoai['mon'][0]);
        $this->assertStringNotContainsString('gia_von', (string) json_encode($kq));

        // Bo quyen tra cuu hoa don thi khong thay don noi khac.
        $quanLy->activeRole()?->revokePermissionTo('TraCuu:DonHang');
        $this->assertCount(1, LichSuMua::cua($this->lamViec('ql.a01@example.com', 'A01'), $this->chung)['don']);

        // Don trong pham vi nhung da huy thi khong con bao hanh.
        DB::table('don_hang')->where('id', $this->donA)->update(['trang_thai' => 'da_huy']);
        $don = LichSuMua::cua($this->lamViec('ql.a01@example.com', 'A01'), $this->chung)['don'][0];
        $this->assertSame(['Đã hủy', null], [$don['trang_thai'], $don['mon'][0]['con_bao_hanh']]);
    }

    private function khach(string $so): KhachHang
    {
        $id = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => $so, 'ten' => 'Khách '.$so]);

        return KhachHang::query()->findOrFail($id);
    }

    private function mua(KhachHang $khach, string $ma, string $trangThai = 'hoan_thanh'): int
    {
        $don = $this->don($ma, [[$this->op, 1]])->id;
        DB::table('don_hang')->where('id', $don)->update(['khach_hang_id' => $khach->id, 'trang_thai' => $trangThai, 'hoan_thanh_luc' => $trangThai === 'hoan_thanh' ? now() : null]);

        return $don;
    }
}
