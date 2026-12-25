<?php

namespace Tests\Feature;

use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

class QuyTacDuyetTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen, TaoPhieuNhapHang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    private function duoc(string $email, string $ma, ?int $nguoiLap = null): bool
    {
        return app(QuyTacDuyet::class)->duocDuyet($this->nhanVien($email), OrgUnit::query()->where('code', $ma)->firstOrFail(), $nguoiLap);
    }

    public function test_dung_cap_duoc_duyet_khac_nhanh_thi_khong(): void
    {
        foreach (['ql.a01', 'ql.mienbac', 'ql.chuoia', 'ql.hanoi', 'chu'] as $ten) {
            $this->assertTrue($this->duoc($ten.'@example.com', 'A01'), $ten);
        }

        $this->assertFalse($this->duoc('ql.chuoib@example.com', 'A01'));
        $this->assertFalse($this->duoc('ql.hanoi@example.com', 'A11'));
        // Quan ly cap duoi khong duyet viec cua cap tren.
        $this->assertFalse($this->duoc('ql.a01@example.com', 'A-MB'));
    }

    public function test_thieu_quyen_thi_khong_duyet(): void
    {
        foreach (['thukho.a01', 'thungan.a01', 'ketoan'] as $ten) {
            $this->assertFalse($this->duoc($ten.'@example.com', 'A01'), $ten);
        }

        // Quan ly A01 kiem thu ngan A02: quyen o A01 khong theo sang A02, du dang lam viec o dau.
        $this->assertFalse($this->duoc('ql.a01@example.com', 'A02'));
        $this->lamViec('ql.a01@example.com', 'A02');
        $this->assertTrue($this->duoc('ql.a01@example.com', 'A01'));
        $this->assertFalse($this->duoc('ql.a01@example.com', 'A02'));

        $this->nhanVien('ql.a01@example.com')->forceFill(['is_active' => false])->save();
        $this->assertFalse($this->duoc('ql.a01@example.com', 'A01'));
    }

    public function test_khong_tu_duyet_tru_chu(): void
    {
        $quanLy = $this->nhanVien('ql.a01@example.com');
        $chu = $this->nhanVien('chu@example.com');

        $this->assertFalse($this->duoc($quanLy->email, 'A01', $quanLy->id));
        $this->assertTrue($this->duoc($quanLy->email, 'A01', $chu->id));
        $this->assertTrue($this->duoc($chu->email, 'A01', $chu->id));

        $phieu = $this->phieuNhap($this->donVi('A01'), $quanLy->id);

        try {
            app(QuyTacDuyet::class)->duyetPhieu('phieu_nhap_hang', $phieu, $quanLy, 'hoan_thanh');
            $this->fail('Phải bị từ chối.');
        } catch (AuthorizationException $loi) {
            $this->assertSame('Bạn không được tự duyệt phiếu mình lập.', $loi->getMessage());
        }
        $this->assertDatabaseHas('phieu_nhap_hang', ['id' => $phieu, 'trang_thai' => 'cho_duyet', 'nguoi_duyet_id' => null]);

        $cuaChu = $this->phieuNhap($this->donVi('A01'), $chu->id);
        app(QuyTacDuyet::class)->duyetPhieu('phieu_nhap_hang', $cuaChu, $chu, 'hoan_thanh');
        $this->assertDatabaseHas('phieu_nhap_hang', ['id' => $cuaChu, 'trang_thai' => 'hoan_thanh', 'nguoi_duyet_id' => $chu->id]);
    }

    public function test_duyet_luu_nguoi_duyet_va_chi_co_hieu_luc_mot_lan(): void
    {
        $quanLy = $this->nhanVien('ql.a01@example.com');
        $phieu = $this->phieuNhap($this->donVi('A01'), $this->nhanVien('thukho.a01@example.com')->id);
        $lan = 0;
        $duyet = function () use (&$lan, $phieu, $quanLy): void {
            app(QuyTacDuyet::class)->duyetPhieu('phieu_nhap_hang', $phieu, $quanLy, 'hoan_thanh', function () use (&$lan): void {
                $lan++;
            });
        };

        $this->freezeSecond();
        $duyet();
        $this->assertDatabaseHas('phieu_nhap_hang', ['id' => $phieu, 'trang_thai' => 'hoan_thanh', 'nguoi_duyet_id' => $quanLy->id, 'duyet_luc' => now()]);

        $this->assertThrows($duyet, ValidationException::class);
        $this->assertSame(1, $lan);
    }

    public function test_phieu_khong_cho_duyet_khong_ton_tai_hoac_khac_nhanh_bi_tu_choi(): void
    {
        $thuKho = $this->nhanVien('thukho.a01@example.com')->id;
        $duyet = fn (int $id, string $email) => app(QuyTacDuyet::class)->duyetPhieu('phieu_nhap_hang', $id, $this->nhanVien($email), 'hoan_thanh');

        foreach (['ban_nhap', 'da_huy', 'hoan_thanh'] as $trangThai) {
            $phieu = $this->phieuNhap($this->donVi('A01'), $thuKho, $trangThai);
            $this->assertThrows(fn () => $duyet($phieu, 'ql.a01@example.com'), ValidationException::class);
        }
        $this->assertThrows(fn () => $duyet(999999, 'ql.a01@example.com'), ValidationException::class);

        $phieu = $this->phieuNhap($this->donVi('A01'), $thuKho);
        $this->assertThrows(fn () => $duyet($phieu, 'ql.chuoib@example.com'), AuthorizationException::class);
        $this->assertDatabaseHas('phieu_nhap_hang', ['id' => $phieu, 'trang_thai' => 'cho_duyet', 'nguoi_duyet_id' => null]);
    }

    public function test_viec_kem_theo_loi_thi_phieu_van_cho_duyet(): void
    {
        $phieu = $this->phieuNhap($this->donVi('A01'), $this->nhanVien('thukho.a01@example.com')->id);

        $this->assertThrows(fn () => app(QuyTacDuyet::class)->duyetPhieu(
            'phieu_nhap_hang', $phieu, $this->nhanVien('ql.a01@example.com'), 'hoan_thanh', fn () => throw new RuntimeException('ghi kho lỗi'),
        ), RuntimeException::class);

        $this->assertDatabaseHas('phieu_nhap_hang', ['id' => $phieu, 'trang_thai' => 'cho_duyet', 'nguoi_duyet_id' => null, 'duyet_luc' => null]);
    }

    public function test_phieu_chuyen_kho_xet_pham_vi_theo_cot_noi_goi_chon(): void
    {
        $phieu = DB::table('phieu_chuyen_kho')->insertGetId([
            'tu_don_vi_id' => $this->donVi('A01'), 'den_don_vi_id' => $this->donVi('B01'), 'trang_thai' => 'cho_duyet',
            'nguoi_tao_id' => $this->nhanVien('thukho.a01@example.com')->id,
        ]);
        $duyet = fn (string $email) => app(QuyTacDuyet::class)
            ->duyetPhieu('phieu_chuyen_kho', $phieu, $this->nhanVien($email), 'dang_chuyen', cotDonVi: 'tu_don_vi_id');

        $this->assertThrows(fn () => $duyet('ql.chuoib@example.com'), AuthorizationException::class);
        $duyet('ql.a01@example.com');
        $this->assertDatabaseHas('phieu_chuyen_kho', ['id' => $phieu, 'trang_thai' => 'dang_chuyen']);
    }

    public function test_so_truy_van_khong_tang_theo_so_phan_cong(): void
    {
        $nguoi = $this->nhanVien('ql.a01@example.com');
        $donVi = OrgUnit::query()->where('code', 'B01')->firstOrFail();
        $dem = function () use ($nguoi, $donVi): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(QuyTacDuyet::class)->duocDuyet($nguoi, $donVi);

            return count(DB::getQueryLog());
        };

        $haiPhanCong = $dem();
        $nguoi->assignments()->create(['org_unit_id' => $this->donVi('A11'), 'role_id' => $nguoi->assignments()->value('role_id')]);

        $this->assertSame($haiPhanCong, $dem());
        $this->assertLessThanOrEqual(4, $haiPhanCong);
    }
}
