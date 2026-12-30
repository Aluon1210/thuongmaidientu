<?php

namespace Tests\Feature;

use App\Actions\KiemKe;
use App\Filament\Resources\PhieuKiemKe\Pages\ListPhieuKiemKe;
use App\Filament\Resources\PhieuKiemKe\Pages\XemPhieuKiemKe;
use App\Filament\Resources\PhieuKiemKe\PhieuKiemKeResource;
use App\Filament\Resources\SoKho\Pages\ListSoKho;
use App\Models\ChiTietPhieuKiemKe;
use App\Models\PhieuKiemKe;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh kiem ke. A02 co 5 cai may (gia von 1000) va 5 cai op (gia von 500).
 */
class KiemKeManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_dong_kho')->delete();
        // Du lieu mau co san phieu ton dau ky.
        DB::table('chi_tiet_phieu_kiem_ke')->delete();
        DB::table('phieu_kiem_ke')->delete();
        DB::table('bien_the')->where('id', $this->may)->update(['ma_vach' => '8930000000017']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function nguoi(string $email, string $ma): User
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->flushSession();
        $this->actingAs($nguoi);

        return $nguoi;
    }

    private function thuKho(): User
    {
        $this->nhanVien('thukho.a01@example.com')->assignments()->firstOrCreate(
            ['org_unit_id' => $this->donVi('A02')],
            ['role_id' => DB::table('roles')->where('name', 'Thủ kho')->value('id')],
        );

        return $this->nguoi('thukho.a01@example.com', 'A02');
    }

    private function phieuMoi(): int
    {
        return app(KiemKe::class)->batDau($this->thuKho(), $this->donVi('A02'))->id;
    }

    /** @return Testable<XemPhieuKiemKe> */
    private function trang(int $id): Testable
    {
        return Livewire::test(XemPhieuKiemKe::class, ['record' => $id]);
    }

    private function dong(int $id, int $bienThe): ChiTietPhieuKiemKe
    {
        return ChiTietPhieuKiemKe::query()->where(['phieu_kiem_ke_id' => $id, 'bien_the_id' => $bienThe])->sole();
    }

    private function hanhDong(string $ten, int $id, int $bienThe): TestAction
    {
        return TestAction::make($ten)->table($this->dong($id, $bienThe));
    }

    public function test_lap_phieu_tu_danh_sach(): void
    {
        $this->thuKho();

        Livewire::test(ListPhieuKiemKe::class)
            ->assertSee('Chưa có phiếu kiểm kê nào')
            ->callAction('lap', ['don_vi_id' => $this->donVi('A02'), 'ghi_chu' => 'Cuối tuần'])
            ->assertRedirect(PhieuKiemKeResource::getUrl('view', ['record' => PhieuKiemKe::query()->sole()->id]));

        // Noi dang co phieu mo: bao loi, khong tao them.
        Livewire::test(ListPhieuKiemKe::class)->callAction('lap', ['don_vi_id' => $this->donVi('A02')])->assertNoRedirect();
        $this->assertSame(1, PhieuKiemKe::query()->count());
    }

    public function test_quet_ma_vach_va_ma_hang_thi_cong_don_ma_la_khong_mat_so(): void
    {
        $id = $this->phieuMoi();
        $maHang = DB::table('bien_the')->where('id', $this->op)->value('ma_hang');

        $this->trang($id)
            ->assertSee('Quét mã vạch hoặc gõ mã hàng')
            // Thieu so luot thi trinh duyet gop cac lan quet trung ma (kiem thu may chu khong thay duoc).
            ->assertSeeHtml('$wire.quet(ma, ++luot)')
            ->assertSee('2 / 2 mặt hàng')
            ->call('quet', ' 8930000000017 ')
            ->call('quet', '8930000000017')
            ->assertSee('đã đếm 2')
            ->call('quet', $maHang)
            ->call('quet', 'khong-co-ma-nay')
            ->assertSee('Không có mặt hàng nào mang mã')
            ->call('quet', '');

        $this->assertSame([2, 1], [$this->dong($id, $this->may)->so_luong_dem, $this->dong($id, $this->op)->so_luong_dem]);
    }

    public function test_go_so_phan_biet_0_voi_chua_dem_va_khong_de_len_nguoi_khac(): void
    {
        $id = $this->phieuMoi();
        $trang = $this->trang($id)->callAction($this->hanhDong('nhapSo', $id, $this->may), ['so' => 0]);
        $this->assertSame([0, null], [$this->dong($id, $this->may)->so_luong_dem, $this->dong($id, $this->op)->so_luong_dem]);
        $trang->assertSee('1 / 2 mặt hàng');

        // Mo hop roi nguoi khac quet them: khong ghi.
        $trang->mountAction($this->hanhDong('nhapSo', $id, $this->may))->setActionData(['so' => 4]);
        app(KiemKe::class)->congSoDem($this->thuKho(), $id, $this->may);
        $trang->callMountedAction()->assertNotified();
        $this->assertSame(1, $this->dong($id, $this->may)->so_luong_dem);

        // Dem lai ra dung so cu thi lay so he thong luc nay.
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->may])->update(['so_luong' => 4]);
        $this->trang($id)->callAction($this->hanhDong('nhapSo', $id, $this->may), ['so' => 1]);
        $this->assertSame(4, $this->dong($id, $this->may)->so_luong_he_thong_luc_dem);

        $this->trang($id)->callAction($this->hanhDong('boDem', $id, $this->may));
        $this->assertNull($this->dong($id, $this->may)->so_luong_dem);
    }

    public function test_xem_danh_sach_lech_truoc_khi_gui_roi_quan_ly_duyet(): void
    {
        $id = $this->phieuMoi();
        app(KiemKe::class)->congSoDem($this->thuKho(), $id, $this->may, 3);

        $trang = $this->trang($id)->mountAction('gui')
            ->assertMountedActionModalSee(['Gửi duyệt', '-2', 'Còn 1 mặt hàng chưa đếm'])
            ->assertMountedActionModalDontSee(['Giá vốn', '1.000 ₫']);
        // So doi sau khi mo hop thi khong gui.
        app(KiemKe::class)->congSoDem($this->thuKho(), $id, $this->may);
        $trang->callMountedAction()->assertNotified();
        $this->assertSame('ban_nhap', PhieuKiemKe::query()->findOrFail($id)->trang_thai);

        $this->trang($id)->callAction('gui')->assertActionHidden('gui')->assertActionHidden('duyet');
        $this->assertSame('cho_duyet', PhieuKiemKe::query()->findOrFail($id)->trang_thai);
        $this->assertChuongBaoNguoiDuyet(app(KiemKe::class)->nguoiNhanBao(PhieuKiemKe::query()->findOrFail($id)));
        $this->assertSame(5, $this->ton('A02', $this->may));

        $this->nguoi('ql.chuoia@example.com', 'A');
        $this->trang($id)
            ->assertCanSeeTableRecords([$this->dong($id, $this->may)])
            ->assertCanNotSeeTableRecords([$this->dong($id, $this->op)])
            ->callAction('duyet');
        $this->assertSame(4, $this->ton('A02', $this->may));

        // So kho mo duoc phieu.
        Livewire::test(ListSoKho::class)->assertSee(PhieuKiemKeResource::getUrl('view', ['record' => $id]));
    }

    public function test_duyet_thieu_cho_don_web_thi_hien_canh_bao(): void
    {
        $this->don('A02', [[$this->may, 5]]);
        $id = $this->phieuMoi();
        app(KiemKe::class)->congSoDem($this->thuKho(), $id, $this->may, 3);
        app(KiemKe::class)->gui($this->thuKho(), $id);

        $this->nguoi('ql.chuoia@example.com', 'A');
        $this->trang($id)->callAction('duyet')->assertNotified('Không còn đủ hàng cho đơn trực tuyến');
        $this->assertSame(3, $this->ton('A02', $this->may));
    }

    public function test_tu_choi_kem_ly_do_va_huy(): void
    {
        $id = $this->phieuMoi();
        app(KiemKe::class)->congSoDem($this->thuKho(), $id, $this->may, 3);
        app(KiemKe::class)->gui($this->thuKho(), $id);

        $this->nguoi('ql.chuoia@example.com', 'A');
        $this->trang($id)->callAction('tuChoi', ['ly_do' => 'Đếm lại kệ trên']);
        $this->assertNull($this->dong($id, $this->may)->so_luong_dem);

        $this->thuKho();
        $this->trang($id)->assertSee('Đếm lại kệ trên')->callAction('huy')->assertActionHidden('gui');
        $this->assertSame('da_huy', PhieuKiemKe::query()->findOrFail($id)->trang_thai);
    }

    public function test_quyen_va_pham_vi_tren_duong_dan(): void
    {
        $id = $this->phieuMoi();
        $trang = [PhieuKiemKeResource::getUrl('index'), PhieuKiemKeResource::getUrl('view', ['record' => $id])];

        $this->nguoi('thungan.a01@example.com', 'A01');
        foreach ($trang as $url) {
            $this->assertContains($this->get($url)->status(), [403, 404]);
        }
        // Thu kho dang o A01 khong mo duoc phieu cua A02.
        $this->nguoi('thukho.a01@example.com', 'A01');
        $this->get($trang[1])->assertNotFound();

        // Ke toan chi xem.
        $this->nguoi('ketoan@example.com', 'DN');
        $this->get($trang[1])->assertOk()->assertDontSee('Quét mã vạch');
        $this->trang($id)->assertActionHidden('gui')->assertActionHidden('huy')
            ->assertActionHidden($this->hanhDong('nhapSo', $id, $this->may))
            ->call('quet', '8930000000017')->assertForbidden();
        Livewire::test(ListPhieuKiemKe::class)->assertActionHidden('lap');
    }

    public function test_bo_quyen_o_the_tai_nguyen_thi_mat_quyen(): void
    {
        $this->nguoi('chu@example.com', 'DN');
        $vaiTro = Role::findByName('Thủ kho', 'web');

        Livewire::test(EditRole::class, ['record' => $vaiTro->getKey()])
            ->fillForm([PhieuKiemKeResource::class => []])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame([], $vaiTro->fresh()->permissions->pluck('name')->filter(fn (string $q): bool => str_ends_with($q, ':PhieuKiemKe'))->values()->all());
    }
}
