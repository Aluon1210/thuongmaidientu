<?php

namespace Tests\Feature;

use App\Actions\ChiNhaCungCap;
use App\Models\NhaCungCap;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

class CongNoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen, TaoPhieuNhapHang;

    private const TRIEU = 1_000_000;

    private NhaCungCap $ncc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->ncc = NhaCungCap::query()->create(['ten' => 'Nhà cung cấp']);
        // KHO-05 moi gan quyen cho vai tro mau; Thu kho duoc cap de kiem nguoi o cua hang.
        foreach (['Kế toán', 'Thủ kho'] as $vaiTro) {
            foreach (['ViewAny', 'View', 'Create'] as $viec) {
                Role::findByName($vaiTro, 'web')->givePermissionTo(Permission::findOrCreate($viec.':PhieuChiNhaCungCap', 'web'));
            }
        }
    }

    private function phieu(int $tien, string $trangThai = 'hoan_thanh', string $ma = 'A01'): void
    {
        $id = $this->phieuNhap($this->donVi($ma), $this->nhanVien('chu@example.com')->id, $trangThai);
        DB::table('phieu_nhap_hang')->where('id', $id)->update(['nha_cung_cap_id' => $this->ncc->id, 'tong_tien' => $tien]);
    }

    private function keToan(): User
    {
        return $this->lamViec('ketoan@example.com', 'DN');
    }

    /** @param  array<string, mixed>  $sua */
    private function chi(int $tien, array $sua = [], ?User $nguoi = null): PhieuChiNhaCungCap
    {
        return app(ChiNhaCungCap::class)->ghi($nguoi ?? $this->keToan(), $sua + [
            'nha_cung_cap_id' => $this->ncc->id, 'so_tien' => $tien, 'hinh_thuc' => 'chuyen_khoan', 'ngay_chi' => now('Asia/Ho_Chi_Minh')->toDateString(),
        ]);
    }

    private function conNo(): int
    {
        return (int) NhaCungCap::query()->kemCongNo()->findOrFail($this->ncc->id)->con_no;
    }

    public function test_tra_mot_phan_roi_tra_het(): void
    {
        $this->phieu(30 * self::TRIEU);
        $this->phieu(20 * self::TRIEU, ma: 'B01');
        foreach (['ban_nhap', 'cho_duyet', 'da_huy'] as $chuaTinh) {
            $this->phieu(99 * self::TRIEU, $chuaTinh);
        }

        $phieu = $this->chi(35 * self::TRIEU);

        $this->assertSame(15 * self::TRIEU, $this->conNo());
        $this->assertSame([(int) DB::table('org_units')->where('ma_quoc_gia', 'VN')->value('id'), 35 * self::TRIEU], [$phieu->don_vi_id, $phieu->so_tien]);
        $this->chi(15 * self::TRIEU);
        $this->assertSame(0, $this->conNo());
        $this->assertThrows(fn () => $this->chi(1), ValidationException::class);
    }

    public function test_chi_qua_no_va_dau_vao_sai_khong_ghi_gi(): void
    {
        $this->phieu(self::TRIEU);
        $sai = [
            'so_tien' => [['so_tien' => self::TRIEU + 1], ['so_tien' => 0], ['so_tien' => -1], ['so_tien' => 'abc']],
            'hinh_thuc' => [['hinh_thuc' => 'vi']],
            'ngay_chi' => [['ngay_chi' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()], ['ngay_chi' => '0202-01-01'], ['ngay_chi' => 'mai']],
            'nha_cung_cap_id' => [['nha_cung_cap_id' => 999999]],
            'ghi_chu' => [['ghi_chu' => str_repeat('a', 256)]],
        ];

        foreach ($sai as $khoa => $cac) {
            foreach ($cac as $sua) {
                $this->assertThrows(fn () => $this->chi(1000, $sua), fn (ValidationException $loi): bool => array_key_exists($khoa, $loi->errors()));
            }
        }
        $this->assertSame(0, PhieuChiNhaCungCap::query()->count());
    }

    public function test_gui_lap_chi_ghi_mot_lan(): void
    {
        $this->phieu(10 * self::TRIEU);
        $this->chi(self::TRIEU);

        $this->assertThrows(fn () => $this->chi(self::TRIEU), ValidationException::class);
        $this->assertSame(1, PhieuChiNhaCungCap::query()->count());
    }

    public function test_chi_cap_cong_ty_co_quyen_moi_xem_va_ghi(): void
    {
        $this->phieu(self::TRIEU);
        $thuKho = fn () => $this->lamViec('thukho.a01@example.com', 'A01');
        $quanLy = fn () => $this->lamViec('ql.chuoia@example.com', 'A');

        foreach ([$thuKho, $quanLy] as $nguoi) {
            $this->assertThrows(fn () => $this->chi(1000, nguoi: $nguoi()), AuthorizationException::class);
            $this->assertFalse($nguoi()->can('viewAny', PhieuChiNhaCungCap::class));
        }
        $this->assertTrue($this->keToan()->can('viewAny', PhieuChiNhaCungCap::class));
        $this->assertSame(1000, $this->chi(1000, nguoi: $this->lamViec('chu@example.com', 'DN'))->so_tien);
    }

    public function test_khong_sua_chi_chu_xoa_duoc_va_co_nhat_ky(): void
    {
        $this->phieu(self::TRIEU);
        $phieu = $this->chi(1000);
        $phieu->so_tien = 1;

        $this->assertFalse($phieu->save());
        $this->assertFalse($this->keToan()->can('delete', $phieu));
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->assertTrue($chu->can('delete', $phieu));

        $this->actingAs($chu);
        $phieu->refresh()->delete();

        $this->assertSame(self::TRIEU, $this->conNo());
        $this->assertDatabaseHas('activity_log', ['subject_type' => PhieuChiNhaCungCap::class, 'subject_id' => $phieu->id, 'event' => 'deleted', 'causer_id' => $chu->id]);
    }

    public function test_danh_sach_lay_cong_no_bang_mot_truy_van(): void
    {
        $this->phieu(3000);
        $this->chi(1000);
        $khac = NhaCungCap::query()->create(['ten' => 'Chưa mua']);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $no = NhaCungCap::query()->kemCongNo()->orderByDesc('con_no')->paginate(10)->pluck('con_no', 'id')->all();

        $this->assertCount(2, DB::getQueryLog());
        $this->assertSame([$this->ncc->id => 2000, $khac->id => 0], $no);
    }
}
