<?php

namespace Tests\Feature;

use App\Actions\ChuyenKho;
use App\Actions\KiemKe;
use App\Actions\NhapHang;
use App\Models\PhieuChuyenKho;
use App\Models\PhieuKiemKe;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\User;
use App\Support\ChoDuyet;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Danh sach phieu cho duyet (the KHO-07).
 */
class ChoDuyetTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen, TaoPhieuNhapHang;

    /** Phieu nao cung tao o A01, A02, B01; nguoi lap va nguoi sua la quan ly A01, quan ly mien hoac thu kho. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);

        $id = fn (string $email): int => $this->nhanVien($email)->id;
        $nguoiLap = [$id('thukho.a01@example.com'), $id('ql.a01@example.com'), $id('ql.mienbac@example.com'), $id('chu@example.com')];

        foreach (['A01', 'A02', 'B01'] as $i => $ma) {
            foreach ($nguoiLap as $j => $lap) {
                $sua = $nguoiLap[($j + 1) % 4];
                $trangThai = ($i + $j) % 5 === 0 ? 'ban_nhap' : 'cho_duyet';
                $phieu = $this->phieuNhap($this->donVi($ma), $lap, $trangThai);
                DB::table('phieu_nhap_hang')->where('id', $phieu)->update(['nguoi_sua_id' => $sua]);
                $moc = ['nguoi_tao_id' => $lap, 'trang_thai' => $trangThai, 'created_at' => now(), 'updated_at' => now()];
                DB::table('phieu_kiem_ke')->insert($moc + ['don_vi_id' => $this->donVi($ma), 'loai' => 'kiem_ke', 'nguoi_sua_id' => $j % 2 ? $sua : null]);
                DB::table('phieu_chuyen_kho')->insert($moc + ['tu_don_vi_id' => $this->donVi($ma), 'den_don_vi_id' => $this->donVi($ma === 'A01' ? 'B01' : 'A01')]);
            }
        }
    }

    public function test_danh_sach_dung_bang_nhung_phieu_duyet_duoc_va_mo_duoc(): void
    {
        $phieu = [
            'phieu_nhap_hang' => [PhieuNhapHang::class, NhapHang::class],
            'phieu_chuyen_kho' => [PhieuChuyenKho::class, ChuyenKho::class],
            'phieu_kiem_ke' => [PhieuKiemKe::class, KiemKe::class],
        ];
        $tongDong = 0;

        foreach (User::query()->with('assignments.orgUnit')->get() as $nguoi) {
            foreach ($nguoi->assignments as $phanCong) {
                $nguoi = $this->nhanVien($nguoi->email)->workAt($phanCong->orgUnit);
                $mong = [];

                foreach ($phieu as $loai => [$moHinh, $lop]) {
                    foreach ($moHinh::query()->trongPhamVi($nguoi)->get() as $mot) {
                        if (app($lop)->duocDuyet($nguoi, $mot) && Gate::forUser($nguoi)->allows('view', $mot)) {
                            $mong[] = $loai.'-'.$mot->id;
                        }
                    }
                }

                $co = ChoDuyet::trang($nguoi, 100)->getCollection()->keys()->all();
                sort($mong);
                sort($co);

                $this->assertSame($mong, $co, "{$nguoi->email} o {$phanCong->orgUnit->code}");
                $this->assertSame(count($mong), ChoDuyet::dem($nguoi));
                $tongDong += count($co);
            }
        }

        $this->assertGreaterThan(20, $tongDong);
    }

    public function test_ngoai_pham_vi_khong_quyen_duyet_hoac_phieu_cua_minh_thi_khong_thay(): void
    {
        $noi = fn (string $email, string $ma): array => ChoDuyet::trang($this->lamViec($email, $ma), 100)->getCollection()->pluck('noi')->all();

        $this->assertSame([], $noi('thukho.a01@example.com', 'A01'));
        $this->assertSame([], $noi('thungan.a01@example.com', 'A01'));

        $mienBac = $noi('ql.mienbac@example.com', 'A-MB');
        $this->assertNotEmpty($mienBac);
        $this->assertEmpty(preg_grep('/^Cửa hàng B01/', $mienBac));
        // Chuoi B khong thay phieu xuat di tu chuoi A.
        $this->assertEmpty(preg_grep('/^Cửa hàng A0/', $noi('ql.chuoib@example.com', 'B')));

        $toi = $this->nhanVien('ql.mienbac@example.com');
        $cuaToi = ChoDuyet::trang($this->lamViec($toi->email, 'A-MB'), 100)->getCollection()->pluck('nguoi_lap')->all();
        $this->assertNotContains($toi->name, $cuaToi);
    }

    public function test_phan_trang_mo_duoc_tung_phieu_va_khong_co_gia_von(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->actingAs($chu);
        $tong = ChoDuyet::dem($chu);

        $trang = ChoDuyet::trang($chu, 5, 2);

        $this->assertSame([$tong, 5, 2], [$trang->total(), $trang->count(), $trang->currentPage()]);
        $this->assertSame(['khoa', 'loai', 'ten_loai', 'id', 'noi', 'nguoi_lap', 'cho_tu', 'tong_tien', 'tien_te', 'url'], array_keys($trang->getCollection()->first() ?? []));

        foreach (ChoDuyet::trang($chu, 100)->getCollection()->unique('loai') as $dong) {
            $this->get($dong['url'])->assertOk()->assertSee('Duyệt');
        }
    }

    public function test_nguoi_nhan_chuong_la_nguoi_duyet_duoc_khong_co_ai_thi_la_chu(): void
    {
        $email = fn (iterable $nguoi): array => collect($nguoi)->pluck('email')->sort()->values()->all();
        $phieu = PhieuNhapHang::query()->where('don_vi_id', $this->donVi('A01'))->firstOrFail();
        DB::table('phieu_nhap_hang')->where('id', $phieu->id)->update([
            'nguoi_tao_id' => $this->nhanVien('thukho.a01@example.com')->id,
            'nguoi_sua_id' => $this->nhanVien('ql.a01@example.com')->id,
        ]);

        $this->assertSame(
            ['ql.chuoia@example.com', 'ql.hanoi@example.com', 'ql.mienbac@example.com'],
            $email(app(NhapHang::class)->nguoiNhanBao($phieu->refresh())),
        );

        DB::table('users')->where('email', 'like', 'ql.%')->update(['is_active' => false]);
        $this->assertSame(['chu@example.com'], $email(app(NhapHang::class)->nguoiNhanBao($phieu)));
    }
}
