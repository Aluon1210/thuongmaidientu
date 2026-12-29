<?php

namespace Tests\Feature;

use App\Actions\KiemKe;
use App\Models\ChiTietPhieuKiemKe;
use App\Models\PhieuKiemKe;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Support\DoiSoatKho;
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
 * A02 co 5 cai may (gia von 1000) va 5 cai op (gia von 500), so kho trong.
 */
class KiemKeTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_dong_kho')->delete();
    }

    private function kiemKe(): KiemKe
    {
        return app(KiemKe::class);
    }

    private function nguoi(string $email, string $ma = 'A02'): User
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->actingAs($nguoi);

        return $nguoi;
    }

    /** Thu kho cua A02: tai khoan mau cua A01 duoc phan them o A02. */
    private function thuKho(): User
    {
        $nguoi = $this->nhanVien('thukho.a01@example.com');
        $nguoi->assignments()->firstOrCreate(
            ['org_unit_id' => $this->donVi('A02')],
            ['role_id' => DB::table('roles')->where('name', 'Thủ kho')->value('id')],
        );

        return $this->nguoi('thukho.a01@example.com');
    }

    private function quanLy(): User
    {
        return $this->nguoi('ql.chuoia@example.com', 'A');
    }

    /** @param array<int, int|null> $dem */
    private function phieuChoDuyet(array $dem): int
    {
        $thuKho = $this->thuKho();
        $id = $this->kiemKe()->batDau($thuKho, $this->donVi('A02'))->id;
        $this->kiemKe()->ghiSoDem($thuKho, $id, $dem);
        $this->kiemKe()->gui($thuKho, $id);

        return $id;
    }

    private function ban(int $bienThe): void
    {
        $quanLy = $this->nguoi('ql.a01@example.com', 'A02');
        app(XuLyDonHang::class)->xacNhan($this->don('A02', [[$bienThe, 1]]), $quanLy, $quanLy->id);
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

    public function test_kiem_ke_duoi_so_dang_giu_van_luu_va_canh_bao(): void
    {
        DB::table('ton_kho')->where('don_vi_id', $this->donVi('A02'))->update(['so_luong' => 3]);
        $this->don('A02', [[$this->may, 2], [$this->op, 2]]);
        // May con 1 (< 2 dang giu), op con 2 (du).
        $id = $this->phieuChoDuyet([$this->may => 1, $this->op => 2]);

        $phieu = $this->kiemKe()->duyet($this->quanLy(), $id);

        $this->assertSame(['hoan_thanh', 1, 2], [$phieu->trang_thai, $this->ton('A02', $this->may), $this->ton('A02', $this->op)]);
        $this->assertCount(1, $phieu->canhBao);
        $this->assertStringContainsString('còn 1, ít hơn 2 đang giữ cho đơn trực tuyến', $phieu->canhBao[0]);
    }

    public function test_bat_dau_chup_so_he_thong_va_moi_don_vi_mot_phieu_mo(): void
    {
        $thuKho = $this->thuKho();
        $phieu = $this->kiemKe()->batDau($thuKho, $this->donVi('A02'), 'Cuối tháng');

        $this->assertSame(['kiem_ke', 'ban_nhap'], [$phieu->loai, $phieu->trang_thai]);
        $this->assertSame([[5, null], [5, null]], $phieu->chiTiet->map(fn (ChiTietPhieuKiemKe $d): array => [$d->so_luong_he_thong, $d->so_luong_dem])->all());

        $this->assertStringContainsString('đang có phiếu', $this->biTuChoi(fn () => $this->kiemKe()->batDau($thuKho, $this->donVi('A02'))));
        $this->biTuChoi(fn () => $this->kiemKe()->batDau($thuKho, $this->donVi('B01')), AuthorizationException::class);
        $this->biTuChoi(fn () => $this->kiemKe()->batDau($this->nguoi('chu@example.com', 'DN'), $this->donVi('A')));
        $this->biTuChoi(fn () => $this->kiemKe()->batDau($this->nguoi('thungan.a01@example.com', 'A01'), $this->donVi('A01')), AuthorizationException::class);
        $this->biTuChoi(fn () => $this->kiemKe()->batDau($this->nguoi('ketoan@example.com', 'DN'), $this->donVi('A01')), AuthorizationException::class);
        $this->assertSame(1, PhieuKiemKe::query()->where('loai', 'kiem_ke')->count());

        // Huy roi thi lap phieu moi duoc.
        $this->assertSame('da_huy', $this->kiemKe()->huy($this->thuKho(), $phieu->id)->trang_thai);
        $this->kiemKe()->batDau($this->thuKho(), $this->donVi('A02'));
    }

    public function test_phieu_trong_thi_khong_gui_khong_lech_thi_hoan_thanh_luon(): void
    {
        $thuKho = $this->thuKho();
        $id = $this->kiemKe()->batDau($thuKho, $this->donVi('A02'))->id;
        $this->assertSame('Chưa đếm mặt hàng nào.', $this->biTuChoi(fn () => $this->kiemKe()->gui($thuKho, $id)));
        $this->biTuChoi(fn () => $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may => -1]));
        $this->biTuChoi(fn () => $this->kiemKe()->ghiSoDem($thuKho, $id, [999999 => 1]));
        $this->biTuChoi(fn () => $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may.'abc' => 1]));

        $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may => 5]);

        $this->assertSame('hoan_thanh', $this->kiemKe()->gui($thuKho, $id)->trang_thai);
        $this->assertSame(0, DB::table('bien_dong_kho')->count());
        $this->biTuChoi(fn () => $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may => 1]));
    }

    public function test_duyet_cong_phan_chenh_va_khong_dung_hang_chua_dem(): void
    {
        $id = $this->phieuChoDuyet([$this->may => 3]);
        $this->assertSame(5, $this->ton('A02', $this->may));

        $phieu = $this->kiemKe()->duyet($this->quanLy(), $id);

        $this->assertSame('hoan_thanh', $phieu->trang_thai);
        $this->assertSame([3, 5], [$this->ton('A02', $this->may), $this->ton('A02', $this->op)]);
        $this->assertDatabaseHas('bien_dong_kho', ['loai_chung_tu' => 'phieu_kiem_ke', 'chung_tu_id' => $id, 'so_luong' => -2, 'ton_sau' => 3]);
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
        $this->biTuChoi(fn () => $this->kiemKe()->duyet($this->quanLy(), $id));
        $this->assertSame(3, $this->ton('A02', $this->may));
    }

    public function test_dem_duoc_0_la_thieu_het(): void
    {
        $this->kiemKe()->duyet($this->quanLy(), $this->phieuChoDuyet([$this->may => 0]));

        $this->assertSame(0, $this->ton('A02', $this->may));
    }

    public function test_ban_mot_cai_khi_cho_duyet_thi_cong_chenh_chu_khong_ghi_de(): void
    {
        $id = $this->phieuChoDuyet([$this->may => 4]);
        $this->ban($this->may);
        $this->assertSame(4, $this->ton('A02', $this->may));

        $this->kiemKe()->duyet($this->quanLy(), $id);

        // Con 4 sau khi ban, thieu 1 nen con 3; ghi de bang so dem thi se ra 4.
        $this->assertSame(3, $this->ton('A02', $this->may));
        $this->assertSame(3 - 5, (int) DB::table('bien_dong_kho')->where('bien_the_id', $this->may)->sum('so_luong'));
    }

    public function test_ban_trong_luc_dang_dem_khong_thanh_lech_oan(): void
    {
        $thuKho = $this->thuKho();
        $id = $this->kiemKe()->batDau($thuKho, $this->donVi('A02'))->id;
        $this->kiemKe()->ghiSoDem($this->thuKho(), $id, [$this->may => 5]);
        $this->ban($this->may);
        $this->ban($this->op);
        $this->kiemKe()->ghiSoDem($this->thuKho(), $id, [$this->op => 4]);
        // Luu lai ca phieu: dong may khong doi so nen giu so he thong luc dem.
        $this->kiemKe()->ghiSoDem($this->thuKho(), $id, [$this->may => 5, $this->op => 4]);

        $this->assertSame(0, PhieuKiemKe::query()->findOrFail($id)->chiTiet()->lech()->count());
        $this->assertSame('hoan_thanh', $this->kiemKe()->gui($this->thuKho(), $id)->trang_thai);
        $this->assertSame([4, 4], [$this->ton('A02', $this->may), $this->ton('A02', $this->op)]);
    }

    public function test_cong_don_so_dem_va_ban_giua_hai_lan_quet(): void
    {
        $thuKho = $this->thuKho();
        $id = $this->kiemKe()->batDau($thuKho, $this->donVi('A02'))->id;
        $this->kiemKe()->congSoDem($thuKho, $id, $this->may, 2);
        $this->ban($this->may);
        // Ban cai chua quet: con 2 cai de quet, lay lai so he thong o lan cuoi nen khong lech.
        $this->kiemKe()->congSoDem($this->thuKho(), $id, $this->may);
        $phieu = $this->kiemKe()->congSoDem($this->thuKho(), $id, $this->may);

        $this->assertSame([4, 0], [$phieu->chiTiet->firstWhere('bien_the_id', $this->may)->so_luong_dem, $phieu->chiTiet->firstWhere('bien_the_id', $this->may)->chenhLech()]);

        // Hang ngoai phieu van cong duoc.
        $ngoai = (int) DB::table('bien_the')->whereNotIn('id', [$this->may, $this->op])->value('id');
        $this->assertSame(1, $this->kiemKe()->congSoDem($thuKho, $id, $ngoai)->chiTiet->firstWhere('bien_the_id', $ngoai)->so_luong_dem);

        foreach ([0, -1, 1000001] as $them) {
            $this->biTuChoi(fn () => $this->kiemKe()->congSoDem($thuKho, $id, $this->may, $them));
        }
        $this->biTuChoi(fn () => $this->kiemKe()->congSoDem($thuKho, $id, $this->may, 999999));
        $this->biTuChoi(fn () => $this->kiemKe()->congSoDem($thuKho, $id, 999999));
        $this->biTuChoi(fn () => $this->kiemKe()->congSoDem($this->nguoi('ketoan@example.com', 'DN'), $id, $this->may), AuthorizationException::class);
    }

    public function test_so_dang_thay_da_cu_thi_khong_ghi_dong_nao(): void
    {
        $thuKho = $this->thuKho();
        $id = $this->kiemKe()->batDau($thuKho, $this->donVi('A02'))->id;
        $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may => 3], [$this->may => null]);

        foreach ([[$this->may => 2, $this->op => null], [$this->op => null]] as $soCu) {
            $loi = $this->biTuChoi(fn () => $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->op => 1, $this->may => 9], $soCu));
            $this->assertStringContainsString('vừa được người khác đếm', $loi);
        }
        $dem = fn (): array => PhieuKiemKe::query()->findOrFail($id)->chiTiet->pluck('so_luong_dem', 'bien_the_id')->all();
        $this->assertSame([$this->may => 3, $this->op => null], $dem());

        $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may => 4, $this->op => 1], [$this->may => 3]);
        $this->assertSame([$this->may => 4, $this->op => 1], $dem());
        $this->kiemKe()->gui($thuKho, $id);
        $this->biTuChoi(fn () => $this->kiemKe()->congSoDem($thuKho, $id, $this->may));
    }

    public function test_thieu_hon_so_con_luc_duyet_thi_khong_ghi_gi(): void
    {
        $id = $this->phieuChoDuyet([$this->may => 0, $this->op => 4]);
        $this->ban($this->may);

        $loi = $this->biTuChoi(fn () => $this->kiemKe()->duyet($this->quanLy(), $id));

        $this->assertStringContainsString('chỉ còn 4, không trừ được 5', $loi);
        $this->assertSame('cho_duyet', PhieuKiemKe::query()->findOrFail($id)->trang_thai);
        $this->assertSame([4, 5], [$this->ton('A02', $this->may), $this->ton('A02', $this->op)]);
        $this->assertSame(0, DB::table('bien_dong_kho')->where('loai_chung_tu', 'phieu_kiem_ke')->count());
    }

    public function test_hang_thua_lay_binh_quan_noi_nay_roi_noi_khac_khong_co_thi_tu_choi(): void
    {
        [$noiKhac, $chuaCo] = DB::table('bien_the')->whereNotIn('id', [$this->may, $this->op])->orderBy('id')->limit(2)->pluck('id')->all();
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('B01'), 'bien_the_id' => $noiKhac, 'so_luong' => 1, 'gia_von_binh_quan' => 700]);

        $thuKho = $this->thuKho();
        $id = $this->kiemKe()->batDau($thuKho, $this->donVi('A02'))->id;
        $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may => 6, $noiKhac => 2, $chuaCo => 1]);
        $this->assertStringContainsString('chưa có giá vốn', $this->biTuChoi(fn () => $this->kiemKe()->gui($thuKho, $id)));
        $this->assertSame('ban_nhap', PhieuKiemKe::query()->findOrFail($id)->trang_thai);

        $this->kiemKe()->ghiSoDem($thuKho, $id, [$chuaCo => null]);
        $this->kiemKe()->gui($thuKho, $id);
        $this->kiemKe()->duyet($this->quanLy(), $id);

        $gia = DB::table('bien_dong_kho')->pluck('gia_von', 'bien_the_id')->map(fn ($g): int => (int) $g)->all();
        $this->assertSame([$this->may => 1000, $noiKhac => 700], [$this->may => $gia[$this->may], $noiKhac => $gia[$noiKhac]]);
        $this->assertSame(2, $this->ton('A02', $noiKhac));
        $this->assertSame(0, DoiSoatKho::lech($this->nguoi('chu@example.com', 'DN'))->where('don_vi_id', $this->donVi('A02'))->where('bien_the_id', $noiKhac)->count());
    }

    public function test_ai_duyet_duoc_va_tu_choi_thi_dem_lai_dong_lech(): void
    {
        // Quan ly vung lap, thu kho dem: ca hai khong tu duyet.
        $quanLy = $this->nguoi('ql.mienbac@example.com', 'A-MB');
        $id = $this->kiemKe()->batDau($quanLy, $this->donVi('A02'))->id;
        $thuKho = $this->thuKho();
        $this->kiemKe()->ghiSoDem($thuKho, $id, [$this->may => 4, $this->op => 5]);
        // Luu lai khong doi so: khong thay nguoi dem cuoi.
        $this->assertSame($thuKho->id, $this->kiemKe()->ghiSoDem($this->quanLy(), $id, [$this->may => 4])->nguoi_sua_id);
        $this->kiemKe()->gui($this->thuKho(), $id);

        foreach ([['ql.mienbac@example.com', 'A-MB'], ['thukho.a01@example.com', 'A02'], ['ql.a01@example.com', 'A01']] as [$email, $ma]) {
            $this->biTuChoi(fn () => $this->kiemKe()->duyet($this->nguoi($email, $ma), $id), AuthorizationException::class);
        }
        $this->assertFalse($this->kiemKe()->duocDuyet($this->nguoi('ql.mienbac@example.com', 'A-MB'), PhieuKiemKe::query()->findOrFail($id)));
        $this->assertTrue($this->kiemKe()->duocDuyet($this->quanLy(), PhieuKiemKe::query()->findOrFail($id)));

        $phieu = $this->kiemKe()->tuChoi($this->quanLy(), $id, 'Đếm lại');

        $this->assertSame(['ban_nhap', 'Đếm lại'], [$phieu->trang_thai, $phieu->ly_do_tu_choi]);
        $this->assertSame([$this->may => null, $this->op => 5], $phieu->chiTiet->pluck('so_luong_dem', 'bien_the_id')->all());
        $this->assertSame(5, $this->ton('A02', $this->may));

        // Chu tu lap, tu duyet duoc.
        $chu = $this->nguoi('chu@example.com', 'DN');
        $this->kiemKe()->ghiSoDem($chu, $id, [$this->may => 4]);
        $this->kiemKe()->gui($chu, $id);
        $this->assertSame('hoan_thanh', $this->kiemKe()->duyet($chu, $id)->trang_thai);
    }

    public function test_nguoi_dem_truoc_khong_duoc_duyet_du_nguoi_khac_dem_sau(): void
    {
        $quanLy = $this->quanLy();
        $id = $this->kiemKe()->batDau($this->thuKho(), $this->donVi('A02'))->id;
        $this->kiemKe()->congSoDem($this->quanLy(), $id, $this->may);
        // Nguoi sau cong tiep vao CUNG mat hang roi gui.
        $this->kiemKe()->congSoDem($this->thuKho(), $id, $this->may);
        $this->kiemKe()->gui($this->thuKho(), $id);
        $phieu = PhieuKiemKe::query()->findOrFail($id);

        $this->assertFalse($this->kiemKe()->duocDuyet($quanLy, $phieu));
        $this->assertSame(0, $this->kiemKe()->choDuyet($this->quanLy())->count());
        $this->assertNotContains($quanLy->id, $this->kiemKe()->nguoiNhanBao($phieu)->modelKeys());
        $this->biTuChoi(fn () => $this->kiemKe()->duyet($this->quanLy(), $id), AuthorizationException::class);
        $this->biTuChoi(fn () => $this->kiemKe()->tuChoi($this->quanLy(), $id, 'Đếm lại'), AuthorizationException::class);

        // Nguoi khong dem thi van duyet duoc; chu dem roi van duyet duoc.
        $khac = $this->nguoi('ql.mienbac@example.com', 'A-MB');
        $this->assertTrue($this->kiemKe()->duocDuyet($khac, $phieu));
        $this->assertSame(1, $this->kiemKe()->choDuyet($khac)->count());
        $this->assertSame('ban_nhap', $this->kiemKe()->tuChoi($khac, $id, 'Đếm lại')->trang_thai);

        $chu = $this->nguoi('chu@example.com', 'DN');
        $this->kiemKe()->ghiSoDem($chu, $id, [$this->may => 4]);
        $this->kiemKe()->gui($chu, $id);
        // Bi tu choi roi dem lai thi nguoi dem cu van khong duoc duyet.
        $this->biTuChoi(fn () => $this->kiemKe()->duyet($this->quanLy(), $id), AuthorizationException::class);
        $this->assertSame('hoan_thanh', $this->kiemKe()->duyet($chu, $id)->trang_thai);
    }

    public function test_ton_dau_ky_van_phan_biet_duoc_va_pham_vi_danh_sach(): void
    {
        $this->assertGreaterThan(0, PhieuKiemKe::query()->where('loai', 'ton_dau_ky')->count());
        $this->kiemKe()->batDau($this->thuKho(), $this->donVi('A02'));

        $this->assertSame(1, PhieuKiemKe::query()->trongPhamVi($this->thuKho())->where('loai', 'kiem_ke')->count());
        $a01 = $this->nguoi('thukho.a01@example.com', 'A01');
        $this->assertSame(0, PhieuKiemKe::query()->trongPhamVi($a01)->where('don_vi_id', $this->donVi('A02'))->count());
        $this->assertFalse($a01->can('view', PhieuKiemKe::query()->where('loai', 'kiem_ke')->firstOrFail()));
        $this->assertSame('A02', OrgUnit::query()->findOrFail(PhieuKiemKe::query()->where('loai', 'kiem_ke')->value('don_vi_id'))->code);
    }
}
