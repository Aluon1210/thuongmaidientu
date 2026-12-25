<?php

namespace Tests\Feature;

use App\Actions\NhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\CreatePhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\EditPhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\ListPhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\Pages\ViewPhieuNhapHang;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\BienThe;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh phieu nhap: quet hoac tim hang, luu ban nhap, hoan thanh, duyet, tu choi, pham vi don vi.
 */
class PhieuNhapManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private int $nhaCungCap;

    private BienThe $hang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        DB::table('ton_kho')->delete();
        DB::table('bien_dong_kho')->delete();
        $this->nhaCungCap = DB::table('nha_cung_cap')->insertGetId(['ten' => 'Nhà cung cấp']);
        $this->hang = BienThe::query()->orderBy('id')->firstOrFail();
        $this->hang->update(['ma_vach' => '2000000000017']);
    }

    public function test_scan_adds_a_line_and_scanning_again_raises_the_quantity(): void
    {
        $this->chu();
        $trang = Livewire::test(CreatePhieuNhapHang::class);

        $this->quet($trang, '2000000000017');
        $this->quet($trang, $this->hang->ma_hang);

        $dong = array_values($trang->get('data.dong'));
        $this->assertCount(1, $dong);
        $this->assertSame([$this->hang->id, 2], [$dong[0]['bien_the_id'], (int) $dong[0]['so_luong']]);

        $this->quet($trang, 'khong-co-ma-nay')->assertNotified('Không tìm thấy mặt hàng đang bán khớp "khong-co-ma-nay".');
        $this->assertCount(1, $trang->get('data.dong'));
    }

    public function test_scan_box_is_cleared_in_the_browser_and_every_scan_is_its_own_call(): void
    {
        $this->chu();

        // Gan o quet voi data.quet thi phan hoi cu xoa mat ma dang go; goi khong tham so thi Livewire gop cac luot quet.
        Livewire::test(CreatePhieuNhapHang::class)
            ->assertSeeHtml('$wire.quetMa(ma, ++luot)')
            ->assertDontSeeHtml('data.quet');
    }

    public function test_searching_a_name_with_many_variants_offers_a_choice(): void
    {
        $this->chu();
        $trang = Livewire::test(CreatePhieuNhapHang::class);

        $this->quet($trang, $this->hang->sanPham->ten);
        $this->assertGreaterThan(1, count($trang->get('ketQua')));
        $this->assertSame([], $trang->get('data.dong'));

        $trang->set('data.chon', $this->hang->id);
        $this->assertCount(1, $trang->get('data.dong'));
    }

    public function test_save_draft_then_complete_with_what_is_on_screen(): void
    {
        $this->chu();
        $trang = Livewire::test(CreatePhieuNhapHang::class)->fillForm(['don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $this->nhaCungCap]);
        $khoa = $this->themDong($trang, 10, 100_000);
        $trang->call('create')->assertHasNoFormErrors();

        $phieu = PhieuNhapHang::query()->sole();
        $this->assertSame(['ban_nhap', $this->donVi('A01')], [$phieu->trang_thai, $phieu->don_vi_id]);
        $this->assertSame(0, DB::table('bien_dong_kho')->count());

        // Doi so luong roi bam Hoan thanh luon, chua bam luu.
        $sua = Livewire::test(EditPhieuNhapHang::class, ['record' => $phieu->id]);
        $khoa = array_key_first($sua->get('data.dong'));
        $sua->set("data.dong.{$khoa}.so_luong", 12)->callAction('hoanThanh');

        $phieu->refresh();
        $this->assertSame('hoan_thanh', $phieu->trang_thai);
        $this->assertSame(12, (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->hang->id])->value('so_luong'));

        Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id])->assertOk()->assertSee($this->hang->ma_hang)->assertActionHidden('edit');
        Livewire::test(EditPhieuNhapHang::class, ['record' => $phieu->id])->assertRedirect(PhieuNhapHangResource::getUrl('view', ['record' => $phieu]));
        Livewire::test(ListPhieuNhapHang::class)
            ->assertCanSeeTableRecords([$phieu])
            ->assertActionHasUrl('create', PhieuNhapHangResource::getUrl('create'))
            ->assertActionHasUrl(TestAction::make('view')->table($phieu), PhieuNhapHangResource::getUrl('view', ['record' => $phieu]))
            ->assertActionHidden(TestAction::make('edit')->table($phieu));
    }

    public function test_completing_never_uses_stale_or_invalid_data(): void
    {
        $chu = $this->chu();
        $phieu = app(NhapHang::class)->luu($chu, [
            'don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $this->nhaCungCap,
            'dong' => [['bien_the_id' => $this->hang->id, 'so_luong' => 4, 'gia_nhap' => 1000]],
        ]);
        $trang = Livewire::test(EditPhieuNhapHang::class, ['record' => $phieu->id]);
        $khoa = array_key_first($trang->get('data.dong'));

        // Dang go sai thi khong hoan thanh bang so da luu truoc do.
        $trang->set("data.dong.{$khoa}.so_luong", 0)->callAction('hoanThanh')->assertHasErrors(["data.dong.{$khoa}.so_luong"]);
        $this->assertSame('ban_nhap', $phieu->refresh()->trang_thai);

        // Nguoi khac hoan thanh truoc: bam tiep thi duoc bao, kho khong cong hai lan.
        app(NhapHang::class)->hoanThanh($chu, $phieu->id);
        $trang->set("data.dong.{$khoa}.so_luong", 9)->callAction('hoanThanh')->assertNotified('Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.');
        $this->assertSame(4, (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->hang->id])->value('so_luong'));
    }

    public function test_completing_says_whether_the_goods_arrived_or_wait_for_approval(): void
    {
        $chu = $this->chu();

        $bang = Livewire::test(EditPhieuNhapHang::class, ['record' => $this->phieuTri($chu, 20_000_000)->id]);
        $bang->callAction('hoanThanh')->assertNotified('Đã nhập hàng vào kho.');
        $this->assertDatabaseCount('notifications', 0);

        $vuot = $this->phieuTri($chu, 20_000_001);
        $trang = Livewire::test(EditPhieuNhapHang::class, ['record' => $vuot->id]);
        $trang->mountAction('hoanThanh')->assertMountedActionModalSee('hàng chưa vào kho');
        $trang->callMountedAction()->assertNotified('Phiếu vượt hạn mức, đã chuyển chờ duyệt. Hàng chưa vào kho.');
        $this->assertChuongBaoNguoiDuyet(app(NhapHang::class)->nguoiNhanBao(PhieuNhapHang::query()->where('trang_thai', 'cho_duyet')->sole()));

        $this->assertSame('cho_duyet', $vuot->refresh()->trang_thai);
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
    }

    public function test_reject_shows_the_reason_to_the_maker_then_approve_stocks_in(): void
    {
        $chu = $this->chu();
        $phieu = app(NhapHang::class)->hoanThanh($chu, $this->phieuTri($chu, 25_000_000)->id);

        $trang = Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id])->assertSee('Chờ người có quyền duyệt');
        $trang->callAction('tuChoi', ['ly_do' => '   '])->assertHasActionErrors(['ly_do']);
        $this->assertSame('cho_duyet', $phieu->refresh()->trang_thai);

        Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id])
            ->callAction('tuChoi', ['ly_do' => 'Sai giá'])
            ->assertHasNoActionErrors()
            ->assertSee('Sai giá')
            ->assertActionHidden('duyet');
        Livewire::test(EditPhieuNhapHang::class, ['record' => $phieu->id])->assertSee('Bị từ chối bởi '.$chu->name)->assertSee('Sai giá');

        app(NhapHang::class)->hoanThanh($chu, $phieu->id);
        Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id])
            ->callAction('duyet')
            ->assertNotified('Đã duyệt, hàng đã vào kho.')
            ->assertActionHidden('duyet')
            ->assertDontSee('Sai giá');
        $this->assertSame('hoan_thanh', $phieu->refresh()->trang_thai);
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
    }

    public function test_only_an_approver_sees_the_buttons(): void
    {
        foreach (['Thủ kho', 'Quản lý'] as $vaiTro) {
            foreach (['ViewAny', 'View', 'Create', 'Update'] as $viec) {
                Role::findByName($vaiTro, 'web')->givePermissionTo(Permission::findOrCreate($viec.':PhieuNhapHang', 'web'));
            }
        }
        $thuKho = $this->lamViec('thukho.a01@example.com', 'A01');
        $this->actingAs($thuKho);
        $phieu = app(NhapHang::class)->hoanThanh($thuKho, $this->phieuTri($thuKho, 25_000_000)->id);
        Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id])->assertActionHidden('duyet')->assertActionHidden('tuChoi');

        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));
        Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id])->assertActionVisible('duyet')->assertActionVisible('tuChoi');
    }

    public function test_an_old_screen_cannot_approve_what_it_has_not_shown(): void
    {
        $chu = $this->chu();
        $nhap = app(NhapHang::class);
        $phieu = $nhap->hoanThanh($chu, $this->phieuTri($chu, 25_000_000)->id);
        $cu = Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id]);

        // Nguoi khac tu choi, sua gia roi gui lai trong khi trang cu con mo.
        $this->travel(1)->minutes();
        $nhap->tuChoi($chu, $phieu->id, 'Sai giá');
        $nhap->luu($chu, [
            'don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $this->nhaCungCap,
            'dong' => [['bien_the_id' => $this->hang->id, 'so_luong' => 1, 'gia_nhap' => 90_000_000]],
        ], $phieu->id);
        $nhap->hoanThanh($chu, $phieu->id);

        $cu->callAction('duyet')->assertNotified('Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.');
        $this->assertSame('cho_duyet', $phieu->refresh()->trang_thai);

        // Trang da cap nhat: duyet duoc ban moi; trang thu hai bam tiep thi duoc bao.
        $hai = Livewire::test(ViewPhieuNhapHang::class, ['record' => $phieu->id]);
        $cu->callAction('duyet')->assertNotified('Đã duyệt, hàng đã vào kho.');
        $hai->callAction('duyet')->assertNotified('Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.');
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
    }

    public function test_server_errors_show_on_the_screen_and_nothing_is_saved(): void
    {
        $this->chu();

        $trang = Livewire::test(CreatePhieuNhapHang::class)->fillForm(['don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $this->nhaCungCap]);
        $trang->call('create')->assertHasErrors(['data.dong']);

        $khoa = $this->themDong($trang, 1, 1000);
        $this->hang->update(['dang_hoat_dong' => false]);
        $trang->call('create')->assertHasErrors(["data.dong.{$khoa}.ten"]);

        $this->assertSame(0, PhieuNhapHang::query()->count());
    }

    public function test_store_keeper_only_reaches_receipts_of_their_own_store(): void
    {
        foreach (['ViewAny', 'View', 'Create', 'Update'] as $viec) {
            Role::findByName('Thủ kho', 'web')->givePermissionTo(Permission::findOrCreate($viec.':PhieuNhapHang', 'web'));
        }
        $chu = $this->chu();
        $phieuB01 = app(NhapHang::class)->luu($chu, [
            'don_vi_id' => $this->donVi('B01'), 'nha_cung_cap_id' => $this->nhaCungCap,
            'dong' => [['bien_the_id' => $this->hang->id, 'so_luong' => 1, 'gia_nhap' => 1000]],
        ]);

        $thuKho = $this->lamViec('thukho.a01@example.com', 'A01');
        $this->actingAs($thuKho);
        Livewire::test(ListPhieuNhapHang::class)->assertCanNotSeeTableRecords([$phieuB01]);
        $this->get(PhieuNhapHangResource::getUrl('view', ['record' => $phieuB01]))->assertNotFound();
        $this->get(PhieuNhapHangResource::getUrl('edit', ['record' => $phieuB01]))->assertNotFound();

        $trang = Livewire::test(CreatePhieuNhapHang::class);
        $this->assertSame([$this->donVi('A01')], array_keys(PhieuNhapHangResource::noiNhan()));
        $trang->assertFormSet(['don_vi_id' => $this->donVi('A01')]);
    }

    public function test_no_permission_no_screen(): void
    {
        $this->actingAs($this->nhanVien('thungan.a01@example.com'))
            ->get(PhieuNhapHangResource::getUrl('index'))
            ->assertForbidden();
    }

    private function chu(): User
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->actingAs($chu);

        return $chu;
    }

    /** Ban nhap mot cai, thue KCT, nen tong tien dung bang gia nhap. */
    private function phieuTri(User $nguoi, int $tien): PhieuNhapHang
    {
        return app(NhapHang::class)->luu($nguoi, [
            'don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $this->nhaCungCap,
            'dong' => [['bien_the_id' => $this->hang->id, 'so_luong' => 1, 'gia_nhap' => $tien, 'thue_suat' => 'KCT']],
        ]);
    }

    private function quet(Testable $trang, string $ma): Testable
    {
        return $trang->call('quetMa', $ma);
    }

    private function themDong(Testable $trang, int $soLuong, int $gia): string
    {
        $this->quet($trang, $this->hang->ma_hang);
        $khoa = (string) array_key_first($trang->get('data.dong'));
        $trang->set("data.dong.{$khoa}.so_luong", $soLuong)->set("data.dong.{$khoa}.gia_nhap", $gia);

        return $khoa;
    }
}
