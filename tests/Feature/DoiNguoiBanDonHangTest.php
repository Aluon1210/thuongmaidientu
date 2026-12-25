<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\DoiNguoiBan;
use App\Modules\BaoCao\Filament\Pages\DoanhSoNhanVien;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * BC-03: quan ly doi nguoi ban cua mot don tai quay da hoan thanh, de sua nham luc ban. Quyen dung
 * QuyTacDuyet (Duyet:ChungTu), khong them quyen moi.
 */
class DoiNguoiBanDonHangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }

    private function nguoi(string $email, string $tai): User
    {
        return User::query()->where('email', $email)->firstOrFail()->workAt($this->unit($tai));
    }

    /** @return int id don */
    /** @param array<string, mixed> $them */
    private function donTaiQuay(OrgUnit $donVi, ?User $nguoiBan, array $them = []): int
    {
        return (int) DB::table('don_hang')->insertGetId($them + [
            'kenh' => 'tai_quay',
            'trang_thai' => 'hoan_thanh',
            'don_vi_id' => $donVi->id,
            'nguoi_ban_id' => $nguoiBan?->id,
            'tien_hang' => 500_000,
            'tong_tien' => 500_000,
            'hoan_thanh_luc' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_quan_ly_doi_duoc_va_doanh_so_doi_ngay(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, $thungan);

        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');
        $don = app(DoiNguoiBan::class)->doi($quanLy, $donId, $thukho);

        $this->assertSame($thukho->id, $don->nguoi_ban_id);

        $goc = BaoCaoBanHang::donHoanThanhTrongKhoang(now()->subDay(), now()->addDay())->where('don_hang.id', $donId);
        $ketQua = BaoCaoBanHang::theoNguoiBan($goc, User::query()->whereKey([$thungan->id, $thukho->id]))->get()->keyBy('id');
        $this->assertSame(0, (int) $ketQua[$thungan->id]['tien']);
        $this->assertSame(500_000, (int) $ketQua[$thukho->id]['tien']);

        $nhatKy = Activity::query()->where('subject_id', $donId)->where('subject_type', 'don_hang')->where('event', 'doi_nguoi_ban')->firstOrFail();
        $this->assertSame($quanLy->id, $nhatKy->causer_id);
        $this->assertSame($thungan->id, $nhatKy->properties['old']['nguoi_ban_id']);
        $this->assertSame($thukho->id, $nhatKy->properties['attributes']['nguoi_ban_id']);
        $this->assertNotNull($nhatKy->created_at);
    }

    public function test_don_tra_thi_doi_o_don_goc_cung_chuyen_phan_doanh_so_am(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $gocId = $this->donTaiQuay($a01, $thungan);
        $this->donTaiQuay($a01, $thungan, ['don_goc_id' => $gocId, 'tien_hang' => -200_000, 'tong_tien' => -200_000]);

        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $gocId, $thukho);

        $don = BaoCaoBanHang::donHoanThanhTrongKhoang(now()->subDay(), now()->addDay())->where('don_hang.don_vi_id', $a01->id);
        $ketQua = BaoCaoBanHang::theoNguoiBan($don, User::query()->whereKey([$thungan->id, $thukho->id]))->get()->keyBy('id');
        $this->assertSame(0, (int) $ketQua[$thungan->id]['tien']);
        $this->assertSame(300_000, (int) $ketQua[$thukho->id]['tien']);
    }

    public function test_khong_doi_duoc_o_don_tra(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $gocId = $this->donTaiQuay($a01, $thungan);
        $traId = $this->donTaiQuay($a01, $thungan, ['don_goc_id' => $gocId, 'tien_hang' => -100_000, 'tong_tien' => -100_000]);

        $this->expectException(ValidationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $traId, $thukho);
    }

    public function test_don_chua_hoan_thanh_hoac_da_huy_khong_doi_duoc(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, $thungan, ['trang_thai' => 'da_huy']);

        $this->expectException(ValidationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $donId, $thukho);
    }

    public function test_don_truc_tuyen_bi_tu_choi(): void
    {
        $a01 = $this->unit('A01');
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, null, ['kenh' => 'truc_tuyen']);

        $this->expectException(ValidationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $donId, $thukho);
    }

    public function test_thu_ngan_goi_thang_bi_tu_choi(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, $thungan);

        $this->expectException(AuthorizationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('thungan.a01@example.com', 'A01'), $donId, $thukho);
    }

    public function test_nguoi_moi_khong_co_phan_cong_bi_tu_choi(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $quanLyChuoiB = User::query()->where('email', 'ql.chuoib@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, $thungan);

        $this->expectException(ValidationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $donId, $quanLyChuoiB);
    }

    public function test_nguoi_moi_trung_nguoi_cu_bi_tu_choi(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, $thungan);

        $this->expectException(ValidationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $donId, $thungan);
    }

    public function test_quan_ly_khong_tu_chuyen_ve_minh(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, $thungan);

        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');
        $this->expectException(ValidationException::class);
        app(DoiNguoiBan::class)->doi($quanLy, $donId, $quanLy);
    }

    public function test_nguoi_moi_da_nghi_bi_tu_choi(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $thukho->update(['is_active' => false]);
        $donId = $this->donTaiQuay($a01, $thungan);

        $this->expectException(ValidationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $donId, $thukho);
    }

    public function test_nhat_ky_giu_null_khi_don_cu_chua_co_nguoi_ban(): void
    {
        $a01 = $this->unit('A01');
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, null);

        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $donId, $thukho);

        $nhatKy = Activity::query()->where('subject_id', $donId)->where('subject_type', 'don_hang')->where('event', 'doi_nguoi_ban')->firstOrFail();
        $this->assertNull($nhatKy->properties['old']['nguoi_ban_id']);
    }

    public function test_quan_ly_ngoai_pham_vi_bi_tu_choi(): void
    {
        $b01 = $this->unit('B01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($b01, null, ['nguoi_ban_id' => null]);

        $this->expectException(AuthorizationException::class);
        app(DoiNguoiBan::class)->doi($this->nguoi('ql.a01@example.com', 'A01'), $donId, $thungan);
    }

    public function test_nut_hien_voi_quan_ly(): void
    {
        Livewire::actingAs($this->nguoi('ql.a01@example.com', 'A01'))->test(DoanhSoNhanVien::class)
            ->assertActionExists('doiNguoiBan');
    }

    /**
     * Thu kho khong co View:DoanhSoTheoNguoiBan nen bi tu choi vao thang trang nay (403); khong co
     * vai tro nao hien tai vua xem duoc trang vua thieu Duyet:ChungTu, nen hang rao cua nut duoc
     * kiem o muc goi thang hop so_tien tren (test_thu_ngan_goi_thang_bi_tu_choi).
     */
    public function test_nguoi_khong_xem_duoc_trang_bi_tu_choi(): void
    {
        Livewire::actingAs($this->nguoi('thukho.a01@example.com', 'A01'))->test(DoanhSoNhanVien::class)
            ->assertForbidden();
    }

    /**
     * donTheoMa() la noi chan ro ri pham vi (khong co va ngoai pham vi tra ve nhu nhau); mo hop thoai
     * that voi don ngoai pham vi khong co tuy chon nao de chon (Select bi rang buoc theo options cua
     * chinh pham vi do), nen kiem truc tiep ham tra cuu bang Reflection thay vi nop ca bieu mau.
     */
    public function test_tra_cuu_don_ngoai_pham_vi_va_khong_co_deu_tra_ve_null(): void
    {
        $b01 = $this->unit('B01');
        $quanLyChuoiB = User::query()->where('email', 'ql.chuoib@example.com')->firstOrFail();
        $donIdNgoaiPhamVi = $this->donTaiQuay($b01, $quanLyChuoiB);

        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');
        $this->actingAs($quanLy);
        $trang = new DoanhSoNhanVien;
        $ham = new \ReflectionMethod($trang, 'donTheoMa');

        $this->assertNull($ham->invoke($trang, $quanLy, TienIch::ma($donIdNgoaiPhamVi)));
        $this->assertNull($ham->invoke($trang, $quanLy, TienIch::ma($donIdNgoaiPhamVi + 1_000_000)));
    }

    public function test_doi_qua_trang_doanh_so_nhan_vien_thanh_cong(): void
    {
        $a01 = $this->unit('A01');
        $thungan = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $thukho = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $donId = $this->donTaiQuay($a01, $thungan);
        $ma = TienIch::ma($donId);
        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');

        Livewire::actingAs($quanLy)->test(DoanhSoNhanVien::class)
            ->mountAction('doiNguoiBan')
            ->setActionData(['ma_don' => $ma, 'nguoi_ban_moi_id' => $thukho->id])
            ->callMountedAction()
            ->assertTableColumnStateSet('tien', 500_000, $thukho);

        $this->assertSame($thukho->id, (int) DB::table('don_hang')->where('id', $donId)->value('nguoi_ban_id'));
    }
}
