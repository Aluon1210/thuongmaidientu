<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HoanTienMat;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Filament\Pages\HoanTienMatQuay;
use App\Modules\BanTaiQuay\Support\SoQuy;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use App\Modules\ThanhToan\Filament\Pages\HoanTien;
use App\Modules\ThanhToan\Models\ThanhToan;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hoan tien mat cua don web da tra truoc phai duoc duyet roi moi dua tien (chu chot 28/12/2026).
 */
class HoanTienMatTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    private User $quanLy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->actingAs($this->thuNgan = $this->lamViec('thungan.a01@example.com', 'A01'));
        // Thu ngan va quan ly mau chi lam A01: ban, giao, tra deu o A01.
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op, 'so_luong' => 10, 'gia_von_binh_quan' => 500]);
        app(CaLamViec::class)->mo($this->thuNgan, 500_000);
    }

    /** Don web A01 3 cai 300.000d da chuyen khoan QR va giao xong, roi tra $so cai bang tien mat. */
    private function traTienMat(int $so = 1): int
    {
        $don = $this->don('A01', [[$this->op, 3]]);
        DB::table('thanh_toan')->where('don_hang_id', $don->id)->delete();
        app(GhiThanhToan::class)->chuyenKhoanWeb($don->id, 300_000, 'QR'.$don->id);
        $giao = $this->lamViec('ql.a01@example.com', 'A01');
        app(XuLyDonHang::class)->xacNhan($don, $giao, $giao->id);
        app(XuLyDonHang::class)->hoanThanh($don->refresh(), $giao);
        $tra = app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->value('id') => $so], 'Khách đổi ý', 'tien_mat');

        return (int) DB::table('thanh_toan')->where('don_hang_id', $tra->id)->value('id');
    }

    private function khoan(int $id): \stdClass
    {
        return DB::table('thanh_toan')->where('id', $id)->first();
    }

    private function tienCa(): int
    {
        return app(CaLamViec::class)->duKien(app(CaLamViec::class)->dangMo($this->thuNgan));
    }

    private function chi(int $khoan): void
    {
        app(HoanTienMat::class)->chi($this->thuNgan, $khoan);
    }

    private function duyet(User $nguoi, int $khoan, string $viec = 'duyet'): void
    {
        app(HoanTienMat::class)->duyet($nguoi, $khoan, $viec);
    }

    private function biTuChoi(callable $viec, string $loai = ValidationException::class): void
    {
        try {
            $viec();
            $this->fail('Phải bị từ chối.');
        } catch (ValidationException|AuthorizationException $loi) {
            $this->assertInstanceOf($loai, $loi, $loi->getMessage());
        }
    }

    public function test_cho_duyet_chua_ghi_ket_roi_duyet_va_chi_ghi_dung_ca_va_so_quy(): void
    {
        $id = $this->traTienMat();
        $truoc = $this->tienCa();
        $this->assertSame(['cho_thanh_toan', null], [$this->khoan($id)->trang_thai, $this->khoan($id)->thanh_toan_luc]);
        $this->biTuChoi(fn () => $this->chi($id));

        $this->duyet($this->quanLy, $id);
        $this->assertSame(['da_duyet', $this->quanLy->id], [$this->khoan($id)->trang_thai, $this->khoan($id)->nguoi_duyet_id]);
        $this->assertSame($truoc, $this->tienCa());
        $this->biTuChoi(fn () => $this->duyet($this->quanLy, $id));

        // Qua ngay: ca cu khong chi duoc, mo ca moi thi khoan ghi vao ca moi.
        $this->travel(1)->days();
        $this->biTuChoi(fn () => $this->chi($id));
        app(CaLamViec::class)->dong($this->thuNgan, (int) DB::table('ca_lam')->whereNull('dong_luc')->value('id'), 500_000);
        $ca = app(CaLamViec::class)->mo($this->thuNgan, 500_000);

        $this->chi($id);
        $this->assertSame(['da_thanh_toan', $ca->id, $this->thuNgan->id], [$this->khoan($id)->trang_thai, $this->khoan($id)->ca_lam_id, $this->khoan($id)->nguoi_thu_id]);
        $this->assertSame(400_000, $this->tienCa());
        $this->assertSame(100_000, app(SoQuy::class)->ngay($this->donVi('A01'), now('Asia/Ho_Chi_Minh')->toDateString())['chi']);
        $this->biTuChoi(fn () => $this->chi($id));
        $this->assertSame(400_000, $this->tienCa());
    }

    public function test_tu_duyet_va_nguoi_ngoai_pham_vi_bi_chan_chu_thi_duoc(): void
    {
        $id = $this->traTienMat();

        // Thu ngan khong co quyen duyet; quan ly chuoi B va cua hang khac ngoai pham vi.
        $this->biTuChoi(fn () => $this->duyet($this->thuNgan, $id), AuthorizationException::class);
        $this->biTuChoi(fn () => $this->duyet($this->nhanVien('ql.chuoib@example.com'), $id), AuthorizationException::class);
        // Nguoi tao don tra co quyen duyet van khong tu duyet duoc.
        DB::table('don_hang')->whereNotNull('don_goc_id')->update(['nguoi_tao_id' => $this->quanLy->id]);
        foreach (['duyet', 'chuyen_khoan', 'huy'] as $viec) {
            $this->biTuChoi(fn () => $this->duyet($this->quanLy, $id, $viec), AuthorizationException::class);
        }
        $this->assertSame('cho_thanh_toan', $this->khoan($id)->trang_thai);

        $this->duyet($this->nhanVien('chu@example.com'), $id);
        // Thu ngan cua hang khac khong chi duoc.
        $this->actingAs($khac = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($khac, 100_000);
        $this->biTuChoi(fn () => app(HoanTienMat::class)->chi($khac, $id));
        $this->assertSame('da_duyet', $this->khoan($id)->trang_thai);
    }

    public function test_huy_hoac_doi_sang_chuyen_khoan_va_tong_hoan_khong_vuot_so_da_thu(): void
    {
        $huy = $this->traTienMat(2);
        $truoc = $this->tienCa();
        // Khong co ly do thi may chu tu choi, khoan giu nguyen.
        foreach (['', '   ', str_repeat('a', 256)] as $lyDo) {
            $this->biTuChoi(fn () => app(HoanTienMat::class)->duyet($this->quanLy, $huy, 'huy', $lyDo));
        }
        $this->assertSame('cho_thanh_toan', $this->khoan($huy)->trang_thai);
        $nhatKy = fn () => DB::table('activity_log')->where('event', 'huy_hoan_tien_mat')->get();
        $this->assertCount(0, $nhatKy());

        app(HoanTienMat::class)->duyet($this->quanLy, $huy, 'huy', ' Khách nhận lại hàng ');
        $this->assertSame('that_bai', $this->khoan($huy)->trang_thai);
        $this->biTuChoi(fn () => app(HoanTienMat::class)->duyet($this->quanLy, $huy, 'huy', 'Bấm lần nữa'));
        $this->assertCount(1, $nhatKy());
        $this->assertSame('Khách nhận lại hàng', json_decode($nhatKy()[0]->properties, true)['ly_do']);
        $this->biTuChoi(fn () => $this->duyet($this->quanLy, $huy));
        $this->biTuChoi(fn () => $this->chi($huy));

        $doi = $this->traTienMat(1);
        $this->duyet($this->quanLy, $doi);
        $this->duyet($this->quanLy, $doi, 'chuyen_khoan');
        $this->assertSame(['chuyen_khoan', 'cho_thanh_toan', null], [$this->khoan($doi)->hinh_thuc, $this->khoan($doi)->trang_thai, $this->khoan($doi)->nguoi_duyet_id]);
        $this->biTuChoi(fn () => $this->chi($doi));
        $this->assertSame($truoc, $this->tienCa());

        $ketoan = $this->nhanVien('ketoan@example.com');
        $this->actingAs($ketoan->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()));
        Livewire::test(HoanTien::class)->assertCanSeeTableRecords(ThanhToan::query()->whereKey($doi)->get());
    }

    public function test_tra_het_cac_lan_dang_cho_duyet_khong_vuot_so_da_thu(): void
    {
        $id = $this->traTienMat(2);
        $goc = DonHang::query()->findOrFail(DB::table('don_hang')->where('id', $this->khoan($id)->don_hang_id)->value('don_goc_id'));
        $this->duyet($this->quanLy, $id);
        $dong = $goc->chiTiet()->value('id');

        app(TraHang::class)->tra($this->thuNgan, $goc->id, [$dong => 1], 'Trả nốt', 'tien_mat');
        $this->biTuChoi(fn () => app(TraHang::class)->tra($this->thuNgan, $goc->id, [$dong => 1], 'Nữa', 'tien_mat'));
        $this->assertSame(-300_000, (int) DB::table('thanh_toan')->where('so_tien', '<', 0)->sum('so_tien'));
    }

    public function test_don_tra_khi_nhan_van_hoan_ngay(): void
    {
        $don = $this->don('A01', [[$this->op, 1]]);
        $giao = $this->lamViec('ql.a01@example.com', 'A01');
        app(XuLyDonHang::class)->xacNhan($don, $giao, $giao->id);
        app(XuLyDonHang::class)->hoanThanh($don->refresh(), $giao);
        // Nguoi giao khong mo ca: thu ngan nhan tien thu ho vao ca truoc roi moi hoan duoc.
        app(CaLamViec::class)->nhanThuHo($this->thuNgan, (int) DB::table('thanh_toan')->where('don_hang_id', $don->id)->value('id'));

        $tra = app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->value('id') => 1], 'Khách đổi ý', 'tien_mat');

        $this->assertSame('da_thanh_toan', DB::table('thanh_toan')->where('don_hang_id', $tra->id)->value('trang_thai'));
    }

    public function test_man_hinh_duyet_roi_chi(): void
    {
        $id = $this->traTienMat();
        $ban = ThanhToan::query()->findOrFail($id);

        Livewire::test(HoanTienMatQuay::class)->assertCanSeeTableRecords([$ban])->assertTableActionHidden('duyet', $ban)->assertTableActionHidden('chi', $ban);

        $this->actingAs($this->quanLy = $this->lamViec('ql.a01@example.com', 'A01'));
        Livewire::test(HoanTienMatQuay::class)->assertTableActionVisible('duyet', $ban)->callTableAction('duyet', $ban);

        $this->actingAs($this->thuNgan = $this->lamViec('thungan.a01@example.com', 'A01'));
        Livewire::test(HoanTienMatQuay::class)->assertSee('Đã duyệt, đưa tiền')->callTableAction('chi', $ban)->assertCountTableRecords(0);
        $this->assertSame('da_thanh_toan', $this->khoan($id)->trang_thai);
    }

    public function test_man_hinh_huy_khoan_bat_nhap_ly_do(): void
    {
        $id = $this->traTienMat();
        $ban = ThanhToan::query()->findOrFail($id);
        $this->actingAs($this->quanLy = $this->lamViec('ql.a01@example.com', 'A01'));

        Livewire::test(HoanTienMatQuay::class)->callTableAction('huy', $ban)->assertHasTableActionErrors(['ly_do' => 'required']);
        $this->assertSame('cho_thanh_toan', $this->khoan($id)->trang_thai);

        Livewire::test(HoanTienMatQuay::class)->callTableAction('huy', $ban, ['ly_do' => 'Khách nhận lại hàng'])->assertHasNoTableActionErrors();
        $this->assertSame('that_bai', $this->khoan($id)->trang_thai);
    }
}
