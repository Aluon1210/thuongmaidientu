<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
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
 * Nghiep vu xu ly don truc tuyen (thay doi OpenSpec man-hinh-don-truc-tuyen).
 */
class XuLyDonHangTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
    }

    public function test_xac_nhan_tru_ton_ghi_so_kho_gia_von_va_seri(): void
    {
        // Hai dong cung bien the (hang bao hanh): cong gop khi tru.
        $don = $this->don('A02', [[$this->may, 1], [$this->may, 1], [$this->op, 3]]);
        DB::table('ton_kho')->where('bien_the_id', $this->may)->update(['gia_von_binh_quan' => 7000]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $dong = $don->chiTiet->pluck('id')->all();

        app(XuLyDonHang::class)->xacNhan($don, $nguoi, $nguoi->id, [$dong[0] => ' SN-1 ', $dong[1] => '', $dong[2] => 'BO-QUA']);

        $don->refresh();
        $this->assertSame(['dang_giao', $nguoi->id], [$don->trang_thai, $don->nguoi_giao_id]);
        $this->assertNotNull($don->bat_dau_giao_luc);
        $this->assertSame([3, 2], [$this->ton('A02', $this->may), $this->ton('A02', $this->op)]);
        $soKho = DB::table('bien_dong_kho')->where('loai_chung_tu', 'don_hang')->where('chung_tu_id', $don->id)->orderBy('bien_the_id')->get();
        $this->assertSame([[-2, 3], [-3, 2]], $soKho->map(fn ($d) => [(int) $d->so_luong, (int) $d->ton_sau])->all());
        $this->assertSame([7000, 7000, 500], $don->chiTiet->pluck('gia_von')->all());
        $this->assertSame(['SN-1', null, null], $don->chiTiet->pluck('so_seri')->all());
        $this->assertDatabaseHas('activity_log', ['subject_type' => 'don_hang', 'subject_id' => $don->id, 'event' => 'xac_nhan', 'causer_id' => $nguoi->id]);
    }

    public function test_thieu_ton_thi_khong_ghi_gi(): void
    {
        $don = $this->don('A02', [[$this->op, 2], [$this->may, 1]]);
        DB::table('ton_kho')->where('bien_the_id', $this->may)->update(['so_luong' => 0]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');

        $this->assertTuChoi('còn 0', fn () => app(XuLyDonHang::class)->xacNhan($don, $nguoi, $nguoi->id));

        $this->assertSame('cho_xac_nhan', $don->refresh()->trang_thai);
        $this->assertSame(5, $this->ton('A02', $this->op));
        $this->assertSame(0, DB::table('bien_dong_kho')->where('loai_chung_tu', 'don_hang')->count());
    }

    public function test_nguoi_giao_phai_thuoc_cua_hang_cua_don(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $ngoai = $this->nhanVien('thungan.a01@example.com');

        $this->assertTuChoi('tại cửa hàng', fn () => app(XuLyDonHang::class)->xacNhan($don, $nguoi, $ngoai->id));
        $this->assertSame(5, $this->ton('A02', $this->op));
    }

    public function test_ngoai_pham_vi_hoac_khong_co_quyen_thi_bi_chan(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);

        foreach ([['thungan.a01@example.com', 'A01'], ['ketoan@example.com', 'DN'], ['thukho.a01@example.com', 'A01']] as [$email, $ma]) {
            try {
                app(XuLyDonHang::class)->huy($don, $this->lamViec($email, $ma), 'thử');
                $this->fail($email.' không được hủy đơn');
            } catch (AuthorizationException) {
                $this->assertSame('cho_xac_nhan', $don->refresh()->trang_thai);
            }
        }
    }

    public function test_goi_lai_tren_don_da_xu_ly_chi_tru_ton_mot_lan(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $xuLy = app(XuLyDonHang::class);
        $xuLy->xacNhan($don, $nguoi, $nguoi->id);

        $this->assertTuChoi('đã được xử lý', fn () => $xuLy->xacNhan($don, $nguoi, $nguoi->id));
        $this->assertTuChoi('đã được xử lý', fn () => $xuLy->huy($don, $nguoi, 'trễ'));
        // Chu doanh nghiep vuot qua quy tac phan quyen nhung khong vuot qua trang thai.
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->assertTuChoi('đã được xử lý', fn () => $xuLy->huy($don, $chu, 'trễ'));
        $this->assertSame(4, $this->ton('A02', $this->op));
    }

    public function test_huy_don_cho_khong_doi_ton(): void
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');

        $this->assertTuChoi('lý do', fn () => app(XuLyDonHang::class)->huy($don, $nguoi, '  '));
        app(XuLyDonHang::class)->huy($don, $nguoi, 'Hết hàng');

        $don->refresh();
        $this->assertSame(['da_huy', 'Hết hàng', $nguoi->id], [$don->trang_thai, $don->getAttribute('ly_do_huy'), (int) $don->getAttribute('nguoi_huy_id')]);
        $this->assertNotNull($don->huy_luc);
        $this->assertSame('that_bai', DB::table('thanh_toan')->where('don_hang_id', $don->id)->value('trang_thai'));
        $this->assertSame(5, $this->ton('A02', $this->op));
    }

    public function test_hoan_thanh_thu_tien_vao_ca_va_ghi_han_bao_hanh_theo_gio_viet_nam(): void
    {
        DB::table('san_pham')->where('id', DB::table('bien_the')->where('id', $this->may)->value('san_pham_id'))->update(['so_thang_bao_hanh' => 1]);
        $don = $this->don('A02', [[$this->may, 1], [$this->op, 1]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $xuLy = app(XuLyDonHang::class);
        $xuLy->xacNhan($don, $nguoi, $nguoi->id);
        $ca = DB::table('ca_lam')->insertGetId(['don_vi_id' => $don->don_vi_id, 'thu_ngan_id' => $nguoi->id, 'tien_dau_ca' => 0, 'mo_luc' => now()]);

        // 18:00 UTC ngay 30/01 la 01:00 ngay 31/01 o Viet Nam; cong 1 thang ra cuoi thang 2.
        $this->travelTo('2027-01-30 18:00:00');
        $dong = $don->chiTiet->pluck('id')->all();
        $xuLy->hoanThanh($don, $nguoi, [$dong[0] => 'SN-BU']);

        $don->refresh();
        $this->assertSame('hoan_thanh', $don->trang_thai);
        $this->assertSame('2027-01-30 18:00:00', $don->hoan_thanh_luc?->format('Y-m-d H:i:s'));
        $this->assertSame(['2027-02-28', null], $don->chiTiet->map(fn ($d) => $d->bao_hanh_den?->toDateString())->all());
        $this->assertSame('SN-BU', $don->chiTiet->first()?->so_seri);
        $thu = DB::table('thanh_toan')->where('don_hang_id', $don->id)->sole();
        $this->assertSame(['da_thanh_toan', $nguoi->id, $ca, $don->tong_tien], [$thu->trang_thai, (int) $thu->nguoi_thu_id, (int) $thu->ca_lam_id, (int) $thu->so_tien]);
        $this->assertNotNull($thu->thanh_toan_luc);
        $this->assertSame([4, 4], [$this->ton('A02', $this->may), $this->ton('A02', $this->op)]);
    }

    public function test_giao_khong_thanh_nhap_lai_va_tinh_lai_gia_von(): void
    {
        $don = $this->don('A02', [[$this->op, 2]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $xuLy = app(XuLyDonHang::class);
        $xuLy->xacNhan($don, $nguoi, $nguoi->id);
        // Trong luc dang giao, ton con 3 co gia von khac.
        DB::table('ton_kho')->where('bien_the_id', $this->op)->update(['gia_von_binh_quan' => 1000]);

        $xuLy->giaoThatBai($don, $nguoi, 'Khách không nhận');

        $this->assertSame(['giao_that_bai', 'Khách không nhận'], [$don->refresh()->trang_thai, $don->getAttribute('ly_do_huy')]);
        $this->assertSame(5, $this->ton('A02', $this->op));
        // (3 x 1000 + 2 x 500) / 5
        $this->assertSame(800, (int) DB::table('ton_kho')->where('bien_the_id', $this->op)->value('gia_von_binh_quan'));
        $this->assertSame('that_bai', DB::table('thanh_toan')->where('don_hang_id', $don->id)->value('trang_thai'));
        $this->assertSame([-2, 2], DB::table('bien_dong_kho')->where('loai_chung_tu', 'don_hang')->orderBy('id')->pluck('so_luong')->map(fn ($s) => (int) $s)->all());
    }

    public function test_quan_ly_tinh_xu_ly_duoc_don_cua_hang_trong_tinh(): void
    {
        $xuLy = app(XuLyDonHang::class);
        $trong = $this->don('A02', [[$this->op, 1]]);
        $ngoai = $this->don('B01', [[$this->op, 1]]);
        $quanLy = $this->lamViec('ql.hanoi@example.com', 'T-HN');

        $xuLy->huy($trong, $quanLy, 'thử');
        $this->assertSame('da_huy', $trong->refresh()->trang_thai);
        $this->assertSame([$trong->don_vi_id], DonHang::query()->trucTuyenThayDuoc($quanLy)->pluck('don_vi_id')->all());

        $this->expectException(AuthorizationException::class);
        $xuLy->huy($ngoai, $quanLy, 'thử');
    }

    private function assertTuChoi(string $chua, callable $goi): void
    {
        try {
            $goi();
            $this->fail('Đáng lẽ bị từ chối: '.$chua);
        } catch (ValidationException $loi) {
            $this->assertStringContainsString($chua, $loi->getMessage());
        }
    }
}
