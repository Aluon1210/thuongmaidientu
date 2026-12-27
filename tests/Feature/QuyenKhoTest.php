<?php

namespace Tests\Feature;

use App\Actions\ChiNhaCungCap;
use App\Actions\NhapHang;
use App\Filament\Pages\ChonHang;
use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Filament\Resources\SanPham\SanPhamResource;
use App\Filament\Resources\SoKho\SoKhoResource;
use App\Models\BienDongKho;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

class QuyenKhoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen, TaoPhieuNhapHang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }

    private function dangNhap(string $email, string $ma): User
    {
        $nguoi = $this->lamViec($email, $ma);
        // Doi nguoi giua mot kiem thu: bo phien cu, neu khong bi day ve trang dang nhap.
        $this->flushSession();
        $this->actingAs($nguoi);

        return $nguoi;
    }

    public function test_tung_vai_tro_mo_thang_duong_dan(): void
    {
        $this->phieuNhap($this->donVi('A01'), $this->nhanVien('chu@example.com')->id, 'ban_nhap');
        $phieu = (int) DB::table('phieu_nhap_hang')->value('id');
        $ncc = (int) DB::table('nha_cung_cap')->value('id');
        $trang = [
            'ncc' => NhaCungCapResource::getUrl('index'),
            'phieu' => PhieuNhapHangResource::getUrl('index'),
            'xem' => PhieuNhapHangResource::getUrl('view', ['record' => $phieu]),
            'lap' => PhieuNhapHangResource::getUrl('create'),
            'sua' => PhieuNhapHangResource::getUrl('edit', ['record' => $phieu]),
            'sp' => SanPhamResource::getUrl('index'),
            'tao_sp' => SanPhamResource::getUrl('create'),
            'cong_no' => NhaCungCapResource::getUrl('cong-no', ['record' => $ncc]),
            'so_kho' => SoKhoResource::getUrl('index'),
            'chon' => ChonHang::getUrl(),
        ];
        $duoc = [
            'thukho.a01@example.com|A01' => ['ncc', 'phieu', 'xem', 'lap', 'sua', 'sp', 'tao_sp', 'so_kho'],
            // Cong no va phieu chi chi mo o cap cong ty.
            'ketoan@example.com|DN' => ['ncc', 'phieu', 'xem', 'cong_no', 'so_kho'],
            'ql.a01@example.com|A01' => ['ncc', 'phieu', 'xem', 'lap', 'sua', 'sp', 'so_kho', 'chon'],
            'thungan.a01@example.com|A01' => [],
        ];

        foreach ($duoc as $nguoi => $mo) {
            $this->dangNhap(...explode('|', $nguoi));
            foreach ($trang as $ten => $url) {
                $phanHoi = $this->get($url);
                $maLoi = $phanHoi->status();
                $this->assertSame(in_array($ten, $mo, true), $maLoi === 200, "$nguoi $ten tra $maLoi ".$phanHoi->headers->get('Location'));
                $this->assertContains($maLoi, [200, 403, 404], "$nguoi $ten");
            }
        }
    }

    public function test_nguoi_cua_hang_khac_khong_mo_duoc_phieu(): void
    {
        $this->phieuNhap($this->donVi('B01'), $this->nhanVien('chu@example.com')->id, 'ban_nhap');
        $phieu = (int) DB::table('phieu_nhap_hang')->value('id');

        $this->dangNhap('thukho.a01@example.com', 'A01');
        foreach (['view', 'edit'] as $trang) {
            $this->assertContains($this->get(PhieuNhapHangResource::getUrl($trang, ['record' => $phieu]))->status(), [403, 404]);
        }
    }

    public function test_thu_kho_lap_quan_ly_duyet_ke_toan_chi(): void
    {
        $this->phieuNhap($this->donVi('A01'), $this->nhanVien('chu@example.com')->id, 'da_huy');
        $ncc = (int) DB::table('nha_cung_cap')->value('id');
        $this->chuanBiHang();

        $thuKho = $this->dangNhap('thukho.a01@example.com', 'A01');
        $phieu = app(NhapHang::class)->luu($thuKho, [
            'don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $ncc,
            'dong' => [['bien_the_id' => $this->may, 'so_luong' => 1, 'gia_nhap' => 25_000_000]],
        ]);
        $this->assertSame('cho_duyet', app(NhapHang::class)->hoanThanh($thuKho, $phieu->id)->trang_thai);

        $quanLy = $this->dangNhap('ql.a01@example.com', 'A01');
        $this->assertSame('hoan_thanh', app(NhapHang::class)->duyet($quanLy, $phieu->id)->trang_thai);
        // Quan ly cua hang co quyen phieu chi nhung cong no chi mo o cap cong ty.
        $this->assertFalse($quanLy->can('viewAny', PhieuChiNhaCungCap::class));
        $this->assertTrue($quanLy->can('viewAny', BienDongKho::class));

        $chi = ['nha_cung_cap_id' => $ncc, 'so_tien' => 1_000_000, 'hinh_thuc' => 'chuyen_khoan', 'ngay_chi' => now('Asia/Ho_Chi_Minh')->toDateString()];
        $this->assertThrows(fn () => app(ChiNhaCungCap::class)->ghi($this->dangNhap('thukho.a01@example.com', 'A01'), $chi), AuthorizationException::class);
        app(ChiNhaCungCap::class)->ghi($this->dangNhap('ketoan@example.com', 'DN'), $chi);
        $this->assertDatabaseCount('phieu_chi_nha_cung_cap', 1);
    }

    public function test_quan_ly_bao_quyen_va_bo_nhiem_duoc(): void
    {
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');

        foreach (['Thủ kho', 'Kế toán'] as $ten) {
            $this->assertSame([], array_diff(RoleSeeder::DEFAULT_ROLES[$ten], RoleSeeder::DEFAULT_ROLES['Quản lý']), $ten);
            $this->assertTrue($quanLy->canAssign($quanLy->activeUnit(), Role::findByName($ten, 'web')), $ten);
        }
    }

    public function test_luu_lai_vai_tro_khong_mat_quyen(): void
    {
        $this->dangNhap('chu@example.com', 'DN');

        foreach (['Thủ kho', 'Kế toán', 'Quản lý'] as $ten) {
            $vaiTro = Role::findByName($ten, 'web');
            Livewire::test(EditRole::class, ['record' => $vaiTro->getKey()])->call('save')->assertHasNoFormErrors();

            $this->assertEqualsCanonicalizing(
                array_values(array_unique(RoleSeeder::DEFAULT_ROLES[$ten])),
                $vaiTro->fresh()->permissions->pluck('name')->all(),
                $ten,
            );
        }
    }

    public function test_bo_quyen_xem_so_kho_o_the_tai_nguyen_thi_mat_quyen(): void
    {
        $this->dangNhap('chu@example.com', 'DN');
        $vaiTro = Role::findByName('Thủ kho', 'web');

        // So kho chi co mot cho danh dau (the tai nguyen); con o thu hai thi bo mot o van giu quyen.
        Livewire::test(EditRole::class, ['record' => $vaiTro->getKey()])
            ->fillForm([SoKhoResource::class => []])
            ->call('save')->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing(
            array_values(array_diff(RoleSeeder::DEFAULT_ROLES['Thủ kho'], ['ViewAny:BienDongKho', 'View:BienDongKho'])),
            $vaiTro->fresh()->permissions->pluck('name')->all(),
        );
    }
}
