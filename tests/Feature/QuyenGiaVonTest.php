<?php

namespace Tests\Feature;

use App\Actions\GhiKho;
use App\Actions\NhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\EditPhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\ListPhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\ViewPhieuNhapHang;
use App\Filament\Resources\SoKho\Pages\ListSoKho;
use App\Models\BienThe;
use App\Models\PhieuNhapHang;
use App\Modules\BaoCao\Filament\Widgets\SoLieuTongQuan;
use App\Modules\Nen\Models\Role;
use App\Modules\NoiDung\Filament\Resources\DanhGia\DanhGiaResource;
use App\Modules\NoiDung\Models\DanhGia;
use App\Support\ChoDuyet;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/** Quyen Xem:GiaVon che gia von, lai gop, gia nhap; Quan ly duyet duoc danh gia o don vi goc. */
class QuyenGiaVonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private BienThe $hang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        DB::table('bien_dong_kho')->delete();
        DB::table('ton_kho')->delete();
        $this->hang = BienThe::query()->orderBy('id')->firstOrFail();
    }

    public function test_vai_tro_mau(): void
    {
        foreach (['Quản lý' => true, 'Kế toán' => true, 'Thủ kho' => false, 'Thu ngân' => false] as $ten => $co) {
            $this->assertSame($co, Role::findByName($ten, 'web')->hasPermissionTo('Xem:GiaVon'), $ten);
        }
    }

    public function test_so_kho_che_gia_von(): void
    {
        app(GhiKho::class)->ghi($this->donVi('A01'), [$this->hang->id => ['so_luong' => 2, 'gia_von' => 123_456]], 'phieu_kiem_ke', 1, $this->nhanVien('chu@example.com'));

        $this->vao('thukho.a01@example.com', 'A01');
        Livewire::test(ListSoKho::class)->assertDontSee('123.456')->assertTableColumnHidden('gia_von');

        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(ListSoKho::class)->assertSee('123.456')->assertTableColumnVisible('gia_von');
    }

    public function test_tong_quan_che_lai_gop_va_gia_tri_ton_theo_gia_von(): void
    {
        app(GhiKho::class)->ghi($this->donVi('A01'), [$this->hang->id => ['so_luong' => 1, 'gia_von' => 123_456]], 'phieu_kiem_ke', 1, $this->nhanVien('chu@example.com'));

        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(SoLieuTongQuan::class)->assertSee(['Lãi gộp', '123.456']);

        Role::findByName('Quản lý', 'web')->revokePermissionTo('Xem:GiaVon');
        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(SoLieuTongQuan::class)->assertSee(['Doanh thu', 'Theo giá bán'])->assertDontSee(['Lãi gộp', '123.456']);
    }

    public function test_phieu_nhap_cua_nguoi_khac_che_gia_o_danh_sach_va_mo_thang(): void
    {
        $khac = $this->phieu('chu@example.com', 111_111);
        $minh = $this->phieu('thukho.a01@example.com', 222_222);

        Livewire::test(ListPhieuNhapHang::class)->assertCanSeeTableRecords([$khac, $minh])
            ->assertSee('222.222')->assertDontSee('111.111');
        Livewire::test(ViewPhieuNhapHang::class, ['record' => $khac->id])->assertOk()->assertSee($this->hang->ma_hang)
            ->assertDontSee(['111.111', 'Tiền hàng', 'Giá chưa thuế', 'Tổng tiền']);
        Livewire::test(ViewPhieuNhapHang::class, ['record' => $minh->id])->assertSee(['222.222', 'Giá chưa thuế']);

        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(ViewPhieuNhapHang::class, ['record' => $khac->id])->assertSee('111.111');
    }

    public function test_sua_ban_nhap_nguoi_khac_phai_go_lai_gia(): void
    {
        $phieu = $this->phieu('chu@example.com', 111_111);
        $this->vao('thukho.a01@example.com', 'A01');

        $trang = Livewire::test(EditPhieuNhapHang::class, ['record' => $phieu->id]);
        $this->assertStringNotContainsString('111111', (string) json_encode($trang->get('data')));
        $khoa = array_key_first($trang->get('data.dong'));

        $trang->call('save')->assertHasFormErrors(["dong.{$khoa}.gia_nhap"]);
        $trang->set("data.dong.{$khoa}.gia_nhap", 0)->call('save')->assertHasFormErrors(["dong.{$khoa}.gia_nhap"]);
        // Nut Hoan thanh (gui duyet) luu truoc nen cung bi chan.
        $trang->set("data.dong.{$khoa}.gia_nhap", null)->callAction('hoanThanh');
        $this->assertSame(['ban_nhap', 111_111], [$phieu->refresh()->trang_thai, $phieu->chiTiet()->sole()->gia_nhap]);

        $trang = Livewire::test(EditPhieuNhapHang::class, ['record' => $phieu->id]);
        $khoa = array_key_first($trang->get('data.dong'));
        $trang->set("data.dong.{$khoa}.gia_nhap", 99_000)->call('save')->assertHasNoFormErrors();
        $this->assertSame(99_000, $phieu->chiTiet()->sole()->gia_nhap);
    }

    public function test_cho_duyet_khong_tra_tong_tien_khi_thieu_quyen(): void
    {
        $phieu = $this->phieu('thukho.a01@example.com', 111_111);
        DB::table('phieu_nhap_hang')->where('id', $phieu->id)->update(['trang_thai' => 'cho_duyet']);

        $this->vao('ql.a01@example.com', 'A01');
        $this->assertSame([111_111], array_column(ChoDuyet::trang($this->nhanVien('ql.a01@example.com'))->items(), 'tong_tien'));

        Role::findByName('Quản lý', 'web')->revokePermissionTo('Xem:GiaVon');
        $this->vao('ql.a01@example.com', 'A01');
        $this->assertSame([null], array_column(ChoDuyet::trang($this->nhanVien('ql.a01@example.com'))->items(), 'tong_tien'));
    }

    public function test_quan_ly_o_don_vi_goc_duyet_duoc_danh_gia(): void
    {
        $this->nhanVien('ql.a01@example.com')->assignments()->create([
            'org_unit_id' => $this->donVi('DN'), 'role_id' => Role::findByName('Quản lý', 'web')->id,
        ]);
        $danhGia = new DanhGia;

        $this->vao('ql.a01@example.com', 'DN');
        $this->assertTrue(DanhGiaResource::canViewAny());
        $this->assertTrue(Gate::allows('update', $danhGia));
        $this->assertFalse(Gate::allows('delete', $danhGia));

        $this->vao('ql.a01@example.com', 'A01');
        $this->assertFalse(DanhGiaResource::canViewAny());
        $this->vao('thukho.a01@example.com', 'A01');
        $this->assertFalse(DanhGiaResource::canViewAny());
    }

    private function phieu(string $email, int $gia): PhieuNhapHang
    {
        $this->vao($email, $email === 'chu@example.com' ? 'DN' : 'A01');
        $ncc = DB::table('nha_cung_cap')->insertGetId(['ten' => 'NCC '.$gia]);

        return app(NhapHang::class)->luu($this->nhanVien($email), [
            'don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $ncc,
            'dong' => [['bien_the_id' => $this->hang->id, 'so_luong' => 1, 'gia_nhap' => $gia, 'thue_suat' => '0']],
        ]);
    }

    private function vao(string $email, string $ma): void
    {
        $this->actingAs($this->lamViec($email, $ma));
    }
}
