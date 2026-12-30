<?php

namespace Tests\Feature;

use App\Actions\ChuyenKho;
use App\Actions\KiemKe;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Models\PhieuChuyenKho;
use App\Modules\Nen\Models\User;
use App\Support\DoiSoatKho;
use App\Support\TraCuuConHang;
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
 * A-KHO co 10 cai may (gia von 1000) va 2 cai op (gia von 500); A01 co 5 cai may (gia von 2000).
 */
class ChuyenKhoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('ton_kho')->delete();
        DB::table('bien_dong_kho')->delete();
        foreach ([['A-KHO', $this->may, 10, 1000], ['A-KHO', $this->op, 2, 500], ['A01', $this->may, 5, 2000]] as [$ma, $bienThe, $so, $gia]) {
            DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe, 'so_luong' => $so, 'gia_von_binh_quan' => $gia]);
        }
    }

    private function chuyenKho(): ChuyenKho
    {
        return app(ChuyenKho::class);
    }

    private function nguoi(string $email, string $ma): User
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->actingAs($nguoi);

        return $nguoi;
    }

    /** Quan ly chuoi A: lap duoc, quan ly vung (cap duoi) khong phu kho chuoi. */
    private function quanLyChuoi(): User
    {
        return $this->nguoi('ql.chuoia@example.com', 'A');
    }

    private function chu(): User
    {
        return $this->nguoi('chu@example.com', 'DN');
    }

    private function thuKhoA01(): User
    {
        return $this->nguoi('thukho.a01@example.com', 'A01');
    }

    /** @param list<array{int, int}> $dong */
    private function duLieu(array $dong, string $tu = 'A-KHO', string $den = 'A01'): array
    {
        return [
            'tu_don_vi_id' => $this->donVi($tu), 'den_don_vi_id' => $this->donVi($den),
            'dong' => array_map(fn (array $d): array => ['bien_the_id' => $d[0], 'so_luong' => $d[1]], $dong),
        ];
    }

    /** @param list<array{int, int}> $dong */
    private function choDuyet(array $dong): int
    {
        $quanLy = $this->quanLyChuoi();
        $id = $this->chuyenKho()->luu($quanLy, $this->duLieu($dong))->id;
        $this->chuyenKho()->gui($quanLy, $id);

        return $id;
    }

    private function biTuChoi(callable $viec, string $loi = ValidationException::class): string
    {
        try {
            $viec();
        } catch (ValidationException|AuthorizationException $e) {
            $this->assertInstanceOf($loi, $e);

            return $e->getMessage();
        }
        $this->fail('Phai bi tu choi.');
    }

    public function test_chuyen_tu_kho_ve_cua_hang_ton_gia_von_va_so_kho_dung(): void
    {
        $id = $this->choDuyet([[$this->may, 3]]);
        $this->assertSame(10, $this->ton('A-KHO', $this->may));

        $phieu = $this->chuyenKho()->duyet($this->chu(), $id);

        $this->assertSame(['dang_chuyen', 1000], [$phieu->trang_thai, $phieu->chiTiet->first()->gia_von]);
        $this->assertNotNull($phieu->xuat_luc);
        // Dang tren duong: khong tinh o dau ca.
        $this->assertSame([7, 5], [$this->ton('A-KHO', $this->may), $this->ton('A01', $this->may)]);
        $this->assertSame([5], array_column(TraCuuConHang::noiCon($this->thuKhoA01(), $this->may)['cua_hang'], 'so_con'));

        // Noi nhan ngung hoat dong khi hang dang tren duong: van phai nhan duoc, khong thi hang ket.
        DB::table('org_units')->where('code', 'A01')->update(['is_active' => false]);
        $phieu = $this->chuyenKho()->nhan($this->thuKhoA01(), $id);

        $this->assertSame(['da_nhan', $this->nhanVien('thukho.a01@example.com')->id], [$phieu->trang_thai, $phieu->nguoi_nhan_id]);
        $this->assertSame(8, $this->ton('A01', $this->may));
        // (5*2000 + 3*1000) / 8
        $this->assertSame(1625, (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->may])->value('gia_von_binh_quan'));
        $this->assertSame([-3, 3], DB::table('bien_dong_kho')->where(['loai_chung_tu' => 'phieu_chuyen_kho', 'chung_tu_id' => $id])->orderBy('id')->pluck('so_luong')->map(intval(...))->all());
        $this->biTuChoi(fn () => $this->chuyenKho()->nhan($this->thuKhoA01(), $id));
        $this->biTuChoi(fn () => $this->chuyenKho()->duyet($this->chu(), $id));
        $this->biTuChoi(fn () => $this->chuyenKho()->huy($this->chu(), $id));
        $this->assertSame([7, 8], [$this->ton('A-KHO', $this->may), $this->ton('A01', $this->may)]);
    }

    public function test_thieu_ton_thi_khong_xuat_dong_nao(): void
    {
        $id = $this->choDuyet([[$this->may, 3], [$this->op, 3]]);

        $loi = $this->biTuChoi(fn () => $this->chuyenKho()->duyet($this->chu(), $id));

        $this->assertStringContainsString('chỉ còn 2, không xuất được 3', $loi);
        $this->assertSame('cho_duyet', PhieuChuyenKho::query()->findOrFail($id)->trang_thai);
        $this->assertSame([10, 2], [$this->ton('A-KHO', $this->may), $this->ton('A-KHO', $this->op)]);
        $this->assertSame(0, DB::table('bien_dong_kho')->count());
    }

    public function test_hang_dang_giu_cho_don_web_thi_khong_chuyen_di_duoc(): void
    {
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->may])->update(['so_luong' => 3]);
        $this->don('A01', [[$this->may, 2]]);
        $lap = function (int $so): int {
            $quanLy = $this->quanLyChuoi();
            $id = $this->chuyenKho()->luu($quanLy, $this->duLieu([[$this->may, $so]], 'A01', 'A-KHO'))->id;
            $this->chuyenKho()->gui($quanLy, $id);

            return $id;
        };

        $id = $lap(2);
        $loi = $this->biTuChoi(fn () => $this->chuyenKho()->duyet($this->chu(), $id));

        $this->assertStringContainsString('chỉ còn 1, 2 đang giữ cho đơn trực tuyến, không xuất được 2', $loi);
        $this->assertSame('cho_duyet', PhieuChuyenKho::query()->findOrFail($id)->trang_thai);
        $this->assertSame(3, $this->ton('A01', $this->may));
        $this->assertSame(0, DB::table('bien_dong_kho')->count());

        $this->assertSame('dang_chuyen', $this->chuyenKho()->duyet($this->chu(), $lap(1))->trang_thai);
        $this->assertSame(2, $this->ton('A01', $this->may));
    }

    public function test_sai_cua_hang_khong_nhan_duoc_va_dang_chuyen_khong_huy_duoc(): void
    {
        $id = $this->choDuyet([[$this->may, 1]]);
        $this->biTuChoi(fn () => $this->chuyenKho()->nhan($this->thuKhoA01(), $id));
        $this->chuyenKho()->duyet($this->chu(), $id);

        foreach ([['ql.chuoib@example.com', 'B'], ['ql.a01@example.com', 'A02'], ['thungan.a01@example.com', 'A01'], ['ketoan@example.com', 'DN']] as [$email, $ma]) {
            $this->biTuChoi(fn () => $this->chuyenKho()->nhan($this->nguoi($email, $ma), $id), AuthorizationException::class);
        }
        $this->biTuChoi(fn () => $this->chuyenKho()->huy($this->quanLyChuoi(), $id));
        $this->assertSame([9, 5], [$this->ton('A-KHO', $this->may), $this->ton('A01', $this->may)]);
    }

    public function test_ai_lap_sua_duyet_tu_choi_va_huy(): void
    {
        $quanLy = $this->quanLyChuoi();
        $id = $this->chuyenKho()->luu($quanLy, $this->duLieu([[$this->may, 1]]))->id;

        // Nguoi khac khong sua, khong gui ho, ke ca chu.
        $this->biTuChoi(fn () => $this->chuyenKho()->gui($this->chu(), $id), AuthorizationException::class);
        $this->biTuChoi(fn () => $this->chuyenKho()->luu($this->chu(), $this->duLieu([[$this->may, 2]]), $id), AuthorizationException::class);

        $phieu = $this->chuyenKho()->luu($this->quanLyChuoi(), $this->duLieu([[$this->may, 2], [$this->op, 1]]), $id);
        $this->assertSame([2, 1], $phieu->chiTiet->pluck('so_luong')->all());
        $this->chuyenKho()->gui($this->quanLyChuoi(), $id);

        // Nguoi lap khong tu duyet; quan ly cua noi nhan khong duyet viec xuat cua kho.
        $this->biTuChoi(fn () => $this->chuyenKho()->duyet($this->quanLyChuoi(), $id), AuthorizationException::class);
        $this->biTuChoi(fn () => $this->chuyenKho()->duyet($this->nguoi('ql.a01@example.com', 'A01'), $id), AuthorizationException::class);
        $this->assertFalse($this->chuyenKho()->duocDuyet($this->quanLyChuoi(), PhieuChuyenKho::query()->findOrFail($id)));

        $this->assertSame('ban_nhap', $this->chuyenKho()->tuChoi($this->chu(), $id)->trang_thai);
        $this->chuyenKho()->gui($this->quanLyChuoi(), $id);
        $this->assertSame('da_huy', $this->chuyenKho()->huy($this->quanLyChuoi(), $id)->trang_thai);
        $this->biTuChoi(fn () => $this->chuyenKho()->duyet($this->chu(), $id));
        $this->assertSame(10, $this->ton('A-KHO', $this->may));
    }

    public function test_dau_vao_sai_va_khac_chuoi(): void
    {
        $quanLy = $this->quanLyChuoi();
        foreach ([
            $this->duLieu([]),
            $this->duLieu([[$this->may, 0]]),
            $this->duLieu([[$this->may, 1], [$this->may, 1]]),
            $this->duLieu([[999999, 1]]),
            $this->duLieu([[$this->may, 1]], 'A-KHO', 'A-KHO'),
            $this->duLieu([[$this->may, 1]], 'A-KHO', 'A-MB'),
        ] as $sai) {
            $this->biTuChoi(fn () => $this->chuyenKho()->luu($quanLy, $sai));
        }
        $this->biTuChoi(fn () => $this->chuyenKho()->luu($quanLy, $this->duLieu([[$this->may, 1]], 'B01', 'A01')), AuthorizationException::class);
        $this->biTuChoi(fn () => $this->chuyenKho()->luu($quanLy, $this->duLieu([[$this->may, 1]], 'A-KHO', 'B01')), AuthorizationException::class);
        // Cung chuoi thi noi nhan khong can trong pham vi nguoi lap.
        $this->chuyenKho()->luu($this->thuKhoA01(), $this->duLieu([[$this->may, 1]], 'A01', 'A02'));
        $this->chuyenKho()->luu($this->chu(), $this->duLieu([[$this->may, 1]], 'A-KHO', 'B01'));
        $this->assertSame(2, PhieuChuyenKho::query()->count());

        // Danh sach: thay phieu gui di hoac nhan ve cua minh.
        $this->assertSame(1, PhieuChuyenKho::query()->trongPhamVi($this->thuKhoA01())->count());
        $this->assertSame(1, PhieuChuyenKho::query()->trongPhamVi($this->nguoi('ql.chuoib@example.com', 'B'))->count());
    }

    public function test_nhan_thieu_thi_nhan_du_roi_kiem_ke_o_noi_nhan(): void
    {
        $id = $this->choDuyet([[$this->may, 3]]);
        $this->chuyenKho()->duyet($this->chu(), $id);
        $this->chuyenKho()->nhan($this->thuKhoA01(), $id);

        // Thieu 1 cai (QD-06): dem duoc 7 thay vi 8.
        $kiemKe = app(KiemKe::class);
        $phieu = $kiemKe->batDau($this->thuKhoA01(), $this->donVi('A01'));
        $kiemKe->ghiSoDem($this->thuKhoA01(), $phieu->id, [$this->may => 7]);
        $kiemKe->gui($this->thuKhoA01(), $phieu->id);
        $kiemKe->duyet($this->chu(), $phieu->id);

        $this->assertSame(7, $this->ton('A01', $this->may));
        $this->assertSame(0, DoiSoatKho::lech($this->chu())->where('don_vi_id', $this->donVi('A01'))->where('bien_the_id', $this->op)->count());
        $this->assertSame(2, (int) DB::table('bien_dong_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->may])->sum('so_luong'));
    }

    public function test_khong_chuyen_kho_giua_hai_nuoc_ke_ca_chu_va_o_chon_noi_nhan_chi_co_cung_nuoc(): void
    {
        $chu = $this->chu();

        foreach (['L-KHO', 'L01'] as $den) {
            $loi = $this->biTuChoi(fn () => $this->chuyenKho()->luu($chu, $this->duLieu([[$this->may, 1]], 'A-KHO', $den)));
            $this->assertStringContainsString('Không chuyển kho giữa hai nước.', $loi);
        }
        $this->assertSame(0, PhieuChuyenKho::query()->count());

        $ten = fn (string $ma): string => DB::table('org_units')->where('code', $ma)->value('name');
        $vn = PhieuChuyenKhoResource::noiNhan($this->donVi('A-KHO'));
        $this->assertContains($ten('A01'), $vn);
        $this->assertNotContains($ten('L01'), $vn);
        $this->assertNotContains($ten('L-KHO'), $vn);
        $this->assertSame([$ten('L-KHO')], array_values(PhieuChuyenKhoResource::noiNhan($this->donVi('L01'))));
    }
}
