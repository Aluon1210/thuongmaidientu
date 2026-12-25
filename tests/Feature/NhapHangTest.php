<?php

namespace Tests\Feature;

use App\Actions\NhapHang;
use App\Models\ChiTietPhieuNhapHang;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

class NhapHangTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private int $nhaCungCap;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('ton_kho')->delete();
        DB::table('bien_dong_kho')->delete();
        $this->nhaCungCap = DB::table('nha_cung_cap')->insertGetId(['ten' => 'Nhà cung cấp']);
        // KHO-05 moi gan quyen cho vai tro mau; o day cap cho Thu kho de kiem.
        foreach (['ViewAny', 'View', 'Create', 'Update'] as $viec) {
            Role::findByName('Thủ kho', 'web')->givePermissionTo(Permission::findOrCreate($viec.':PhieuNhapHang', 'web'));
        }
    }

    /**
     * @param  array<array<string, mixed>>|null  $dong
     * @return array<string, mixed>
     */
    private function duLieu(?array $dong = null, string $ma = 'A01'): array
    {
        return [
            'don_vi_id' => $this->donVi($ma),
            'nha_cung_cap_id' => $this->nhaCungCap,
            'dong' => $dong ?? [['bien_the_id' => $this->may, 'so_luong' => 10, 'gia_nhap' => 100_000, 'thue_suat' => '10']],
        ];
    }

    private function thuKho(): User
    {
        return $this->lamViec('thukho.a01@example.com', 'A01');
    }

    public function test_may_chu_tinh_thue_va_tong_tien_khong_tin_du_lieu_gui_len(): void
    {
        $phieu = app(NhapHang::class)->luu($this->thuKho(), ['tong_tien' => 1, 'tien_thue' => 1, 'trang_thai' => 'hoan_thanh'] + $this->duLieu([
            ['bien_the_id' => $this->may, 'so_luong' => 10, 'gia_nhap' => 100_000, 'thue_suat' => '10'],
            ['bien_the_id' => $this->op, 'so_luong' => 3, 'gia_nhap' => 15_000, 'thue_suat' => '8'],
        ]));

        $this->assertSame([103_600, 1_148_600, 'ban_nhap'], [$phieu->tien_thue, $phieu->tong_tien, $phieu->trang_thai]);
        $this->assertSame(0, DB::table('bien_dong_kho')->count());
    }

    public function test_thue_suat_bo_trong_lay_theo_san_pham_va_kct_khong_co_thue(): void
    {
        $theoSanPham = (string) DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')->where('bien_the.id', $this->may)->value('thue_suat');
        $phieu = app(NhapHang::class)->luu($this->thuKho(), $this->duLieu([
            ['bien_the_id' => $this->may, 'so_luong' => 1, 'gia_nhap' => 1000],
            ['bien_the_id' => $this->op, 'so_luong' => 1, 'gia_nhap' => 1000, 'thue_suat' => 'KCT'],
        ]));

        $this->assertSame([$theoSanPham, 'KCT'], $phieu->chiTiet->pluck('thue_suat')->all());
        $this->assertSame((int) $theoSanPham * 10, $phieu->tien_thue);
    }

    public function test_hoan_thanh_tang_ton_ghi_so_va_tinh_gia_von_binh_quan(): void
    {
        $nhap = app(NhapHang::class);
        foreach ([100_000, 120_000] as $gia) {
            $phieu = $nhap->luu($this->thuKho(), $this->duLieu([['bien_the_id' => $this->may, 'so_luong' => 10, 'gia_nhap' => $gia]]));
            $phieu = $nhap->hoanThanh($this->thuKho(), $phieu->id);
        }

        $this->assertSame('hoan_thanh', $phieu->trang_thai);
        $this->assertNotNull($phieu->hoan_thanh_luc);
        $this->assertDatabaseHas('ton_kho', ['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->may, 'so_luong' => 20, 'gia_von_binh_quan' => 110_000]);
        $this->assertDatabaseHas('bien_dong_kho', ['loai_chung_tu' => 'phieu_nhap_hang', 'chung_tu_id' => $phieu->id, 'so_luong' => 10, 'gia_von' => 120_000, 'ton_sau' => 20]);
    }

    public function test_phieu_hoan_thanh_khong_sua_khong_xoa_duoc_ke_ca_chu(): void
    {
        $nhap = app(NhapHang::class);
        $phieu = $nhap->luu($this->thuKho(), $this->duLieu());
        $nhap->hoanThanh($this->thuKho(), $phieu->id);
        $chu = $this->lamViec('chu@example.com', 'DN');

        $this->assertThrows(fn () => $nhap->luu($chu, $this->duLieu(), $phieu->id), ValidationException::class);
        $this->assertThrows(fn () => $nhap->hoanThanh($chu, $phieu->id), ValidationException::class);

        $phieu = PhieuNhapHang::query()->findOrFail($phieu->id);
        $this->assertFalse($phieu->delete());
        $phieu->tong_tien = 1;
        $this->assertFalse($phieu->save());
        $dong = ChiTietPhieuNhapHang::query()->where('phieu_nhap_hang_id', $phieu->id)->firstOrFail();
        $this->assertFalse($dong->delete());
        $dong->so_luong = 99;
        $this->assertFalse($dong->save());
        $this->assertFalse($this->thuKho()->can('update', $phieu));
        $this->assertSame(10, $this->ton('A01', $this->may));
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
    }

    public function test_sua_ban_nhap_thay_toan_bo_dong(): void
    {
        $nhap = app(NhapHang::class);
        $phieu = $nhap->luu($this->thuKho(), $this->duLieu());
        $sua = $nhap->luu($this->thuKho(), $this->duLieu([['bien_the_id' => $this->op, 'so_luong' => 2, 'gia_nhap' => 500, 'thue_suat' => '0']]), $phieu->id);

        $this->assertSame([$phieu->id, 1000], [$sua->id, $sua->tong_tien]);
        $this->assertSame([$this->op], $sua->chiTiet->pluck('bien_the_id')->all());
    }

    public function test_dau_vao_sai_bi_tu_choi_va_khong_ghi_gi(): void
    {
        $dong = ['bien_the_id' => $this->may, 'so_luong' => 1, 'gia_nhap' => 1000, 'thue_suat' => '10'];
        DB::table('nha_cung_cap')->insert(['id' => 999, 'ten' => 'Ngừng', 'dang_hoat_dong' => false]);
        $sai = [
            'dong' => $this->duLieu([]),
            'dong.0.so_luong' => $this->duLieu([['so_luong' => 0] + $dong]),
            'dong.0.gia_nhap' => $this->duLieu([['gia_nhap' => -1] + $dong]),
            'dong.0.thue_suat' => $this->duLieu([['thue_suat' => '7'] + $dong]),
            'dong.0.bien_the_id' => $this->duLieu([['bien_the_id' => 999999] + $dong]),
            'dong.1.bien_the_id' => $this->duLieu([$dong, $dong]),
            'nha_cung_cap_id' => ['nha_cung_cap_id' => 999] + $this->duLieu(),
            'don_vi_id' => ['don_vi_id' => $this->donVi('A')] + $this->duLieu(),
        ];

        foreach ($sai as $khoa => $duLieu) {
            // Chu thay moi don vi, nen chuoi A bi tu choi vi loai don vi chu khong phai vi pham vi.
            $nguoi = $khoa === 'don_vi_id' ? $this->lamViec('chu@example.com', 'DN') : $this->thuKho();
            try {
                app(NhapHang::class)->luu($nguoi, $duLieu);
                $this->fail("Phải từ chối: $khoa");
            } catch (ValidationException $loi) {
                $this->assertArrayHasKey($khoa, $loi->errors(), $khoa);
            }
        }
        $this->assertSame(0, DB::table('phieu_nhap_hang')->count());

        // Bieu mau gui dong voi khoa bat ky (Filament dung uuid): loi phai bao dung dong do.
        $this->assertThrows(
            fn () => app(NhapHang::class)->luu($this->thuKho(), $this->duLieu(['a1' => $dong, 'b2' => ['bien_the_id' => 999999] + $dong])),
            fn (ValidationException $loi): bool => array_key_exists('dong.b2.bien_the_id', $loi->errors()),
        );
    }

    public function test_sai_quyen_va_khac_cua_hang_bi_tu_choi(): void
    {
        $nhap = app(NhapHang::class);
        $chu = $this->lamViec('chu@example.com', 'DN');
        $cuaB01 = $nhap->luu($chu, $this->duLieu(ma: 'B01'));
        $cuaA01 = $nhap->luu($this->thuKho(), $this->duLieu());

        $viec = [
            'khong co quyen lap' => fn () => $nhap->luu($this->lamViec('thungan.a01@example.com', 'A01'), $this->duLieu()),
            'khong co quyen hoan thanh' => fn () => $nhap->hoanThanh($this->lamViec('thungan.a01@example.com', 'A01'), $cuaA01->id),
            'lap cho cua hang khac' => fn () => $nhap->luu($this->thuKho(), $this->duLieu(ma: 'B01')),
            'sua phieu cua hang khac' => fn () => $nhap->luu($this->thuKho(), $this->duLieu(), $cuaB01->id),
            'chuyen phieu sang cua hang khac' => fn () => $nhap->luu($this->thuKho(), $this->duLieu(ma: 'B01'), $cuaA01->id),
            'hoan thanh phieu cua hang khac' => fn () => $nhap->hoanThanh($this->thuKho(), $cuaB01->id),
        ];
        foreach ($viec as $ten => $lam) {
            $this->assertThrows($lam, AuthorizationException::class);
        }

        $thuKho = $this->thuKho();
        $this->assertFalse($thuKho->can('view', $cuaB01));
        $this->assertTrue($thuKho->can('view', $cuaA01));
        $this->assertSame([$cuaA01->id], PhieuNhapHang::query()->trongPhamVi($thuKho)->pluck('id')->all());
        $this->assertSame(0, DB::table('bien_dong_kho')->count());
    }

    /** Ban nhap mot cai, thue KCT, nen tong tien dung bang gia nhap. */
    private function phieuTri(int $tien, ?User $nguoi = null, string $ma = 'A01'): PhieuNhapHang
    {
        return app(NhapHang::class)->luu($nguoi ?? $this->thuKho(), $this->duLieu([['bien_the_id' => $this->may, 'so_luong' => 1, 'gia_nhap' => $tien, 'thue_suat' => 'KCT']], $ma));
    }

    private function quanLy(): User
    {
        return $this->lamViec('ql.a01@example.com', 'A01');
    }

    public function test_bang_han_muc_thi_nhap_kho_ngay_vuot_mot_dong_thi_cho_duyet(): void
    {
        $nhap = app(NhapHang::class);

        $bang = $nhap->hoanThanh($this->thuKho(), $this->phieuTri(20_000_000)->id);
        $vuot = $nhap->hoanThanh($this->thuKho(), $this->phieuTri(20_000_001)->id);

        $this->assertSame(['hoan_thanh', 'cho_duyet'], [$bang->trang_thai, $vuot->trang_thai]);
        $this->assertNull($vuot->hoan_thanh_luc);
        $this->assertSame(1, $this->ton('A01', $this->may));
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
        // Cho duyet thi khoa: khong sua, khong gui lai.
        $this->assertThrows(fn () => $nhap->luu($this->thuKho(), $this->duLieu(), $vuot->id), ValidationException::class);
        $this->assertThrows(fn () => $nhap->hoanThanh($this->thuKho(), $vuot->id), ValidationException::class);

        // Han muc doc tu Cai dat, khong viet cung trong ma.
        app(BusinessSettings::class)->fill(['purchase_approval_amount' => 500])->save();
        $this->assertSame('cho_duyet', $nhap->hoanThanh($this->thuKho(), $this->phieuTri(501)->id)->trang_thai);
    }

    public function test_quan_ly_duyet_thi_nhap_kho_mot_lan(): void
    {
        $nhap = app(NhapHang::class);
        $phieu = $nhap->hoanThanh($this->thuKho(), $this->phieuTri(25_000_000)->id);
        $quanLy = $this->quanLy();
        $this->assertTrue($nhap->duocDuyet($quanLy, $phieu));

        $duyet = $nhap->duyet($quanLy, $phieu->id);

        $this->assertSame(['hoan_thanh', $quanLy->id], [$duyet->trang_thai, $duyet->nguoi_duyet_id]);
        $this->assertNotNull($duyet->hoan_thanh_luc);
        $this->assertSame(1, $this->ton('A01', $this->may));
        $this->assertFalse($nhap->duocDuyet($quanLy, $duyet));
        $this->assertThrows(fn () => $nhap->duyet($quanLy, $phieu->id), ValidationException::class);
        $this->assertThrows(fn () => $nhap->tuChoi($quanLy, $phieu->id, 'Muộn'), ValidationException::class);
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
    }

    public function test_tu_choi_ve_ban_nhap_giu_ly_do_gui_lai_thi_xoa(): void
    {
        $nhap = app(NhapHang::class);
        $phieu = $nhap->hoanThanh($this->thuKho(), $this->phieuTri(25_000_000)->id);
        foreach (['', '   ', str_repeat('a', 256)] as $sai) {
            $this->assertThrows(fn () => $nhap->tuChoi($this->quanLy(), $phieu->id, $sai), ValidationException::class);
        }

        $tuChoi = $nhap->tuChoi($this->quanLy(), $phieu->id, ' Sai giá ');

        $this->assertSame(['ban_nhap', 'Sai giá'], [$tuChoi->trang_thai, $tuChoi->ly_do_tu_choi]);
        $this->assertSame(0, DB::table('bien_dong_kho')->count());

        $nhap->luu($this->thuKho(), $this->duLieu(), $phieu->id);
        $xong = $nhap->hoanThanh($this->thuKho(), $phieu->id);
        $this->assertSame(['hoan_thanh', null, null], [$xong->trang_thai, $xong->ly_do_tu_choi, $xong->nguoi_duyet_id]);
    }

    public function test_khong_tu_duyet_khong_duyet_cheo_cua_hang_chu_duoc(): void
    {
        $nhap = app(NhapHang::class);
        foreach (['ViewAny', 'View', 'Create', 'Update'] as $viec) {
            Role::findByName('Quản lý', 'web')->givePermissionTo(Permission::findOrCreate($viec.':PhieuNhapHang', 'web'));
        }
        $tuLap = $nhap->hoanThanh($this->quanLy(), $this->phieuTri(25_000_000, $this->quanLy())->id);
        // Thu kho lap, quan ly sua gia roi gui: nguoi sua cuoi cung khong tu duyet.
        $coSua = $this->phieuTri(1000);
        $nhap->luu($this->quanLy(), $this->duLieu([['bien_the_id' => $this->may, 'so_luong' => 1, 'gia_nhap' => 25_000_000]]), $coSua->id);
        $nhap->hoanThanh($this->thuKho(), $coSua->id);
        $chu = $this->lamViec('chu@example.com', 'DN');
        $cuaB01 = $nhap->hoanThanh($chu, $this->phieuTri(25_000_000, $chu, 'B01')->id);

        $viec = [
            [$this->quanLy(), $tuLap->id, 'phiếu mình lập'],
            [$this->quanLy(), $coSua->id, 'lập hoặc sửa'],
            [$this->quanLy(), $cuaB01->id, 'không có quyền duyệt'],
            [$this->thuKho(), $coSua->id, 'không có quyền duyệt'],
        ];
        foreach ($viec as [$nguoi, $id, $loiNhan]) {
            foreach ([fn () => $nhap->duyet($nguoi, $id), fn () => $nhap->tuChoi($nguoi, $id, 'Không')] as $lam) {
                $this->assertThrows($lam, fn (AuthorizationException $loi): bool => str_contains($loi->getMessage(), $loiNhan));
            }
        }
        $this->assertFalse($nhap->duocDuyet($this->quanLy(), $coSua->refresh()));
        $this->assertSame(0, DB::table('bien_dong_kho')->count());
        $this->assertSame(3, DB::table('phieu_nhap_hang')->where('trang_thai', 'cho_duyet')->count());

        foreach ([$tuLap, $coSua, $cuaB01] as $phieu) {
            $this->assertSame('hoan_thanh', $nhap->duyet($chu, $phieu->id)->trang_thai);
        }
    }

    public function test_don_vi_ngung_hoat_dong_thi_khong_duyet_duoc(): void
    {
        $nhap = app(NhapHang::class);
        $phieu = $nhap->hoanThanh($this->thuKho(), $this->phieuTri(25_000_000)->id);
        DB::table('org_units')->where('id', $this->donVi('A01'))->update(['is_active' => false]);
        $chu = $this->lamViec('chu@example.com', 'DN');

        $this->assertThrows(fn () => $nhap->duyet($chu, $phieu->id), ValidationException::class);
        $this->assertSame('ban_nhap', $nhap->tuChoi($chu, $phieu->id, 'Cửa hàng đóng')->trang_thai);
        $this->assertSame(0, DB::table('bien_dong_kho')->count());
    }

    public function test_so_truy_van_khong_tang_theo_so_dong(): void
    {
        $bienThe = DB::table('bien_the')->orderBy('id')->limit(5)->pluck('id')->all();
        $thuKho = $this->thuKho();
        $dem = function (array $ids) use ($thuKho): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(NhapHang::class)->luu($thuKho, $this->duLieu(array_map(fn (int $id): array => ['bien_the_id' => $id, 'so_luong' => 1, 'gia_nhap' => 1], $ids)));

            return count(DB::getQueryLog());
        };

        $dem([$bienThe[0]]);
        $this->assertSame($dem([$bienThe[0]]), $dem($bienThe));
    }
}
