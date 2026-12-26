<?php

namespace Tests\Feature;

use App\Modules\KhachHang\Filament\Resources\KhachHang\KhachHangResource;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\EditKhachHang;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\ListKhachHang;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\ViewKhachHang;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Man hinh khach hang (the KH-01). Quyen, pham vi, lich su mua da co o KhachHangTest; day kiem man hinh.
 */
class KhachHangManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private KhachHang $chung;

    private KhachHang $noiKhac;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->travelTo('2026-12-24 03:00:00');
        $this->chung = KhachHang::query()->create(['so_dien_thoai' => '0912345678', 'ten' => 'Khách Chung', 'ghi_chu' => '<script>alert(1)</script>']);
        $this->noiKhac = KhachHang::query()->create(['so_dien_thoai' => '0100000002', 'ten' => 'Khách Nơi Khác']);
    }

    public function test_danh_sach_theo_pham_vi_va_tim_theo_so(): void
    {
        $this->mua($this->chung, 'A01');
        $this->mua($this->noiKhac, 'B01');
        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));

        Livewire::test(ListKhachHang::class)
            ->assertCanSeeTableRecords([$this->chung])->assertCanNotSeeTableRecords([$this->noiKhac])
            ->searchTable('0912 345')->assertCanSeeTableRecords([$this->chung])
            ->searchTable('0100000002')->assertCanNotSeeTableRecords([$this->noiKhac])->assertSee(KhachHang::KHONG_THAY);

        // Tu khoa la so dien thoai: khong duoc len dia chi trang.
        $this->assertSame([], (new ReflectionProperty(ListKhachHang::class, 'tableSearch'))->getAttributes());
        $this->assertFalse(KhachHangResource::canGloballySearch());
    }

    public function test_ten_va_so_dien_thoai_khach_khong_bi_dich_tu_dong(): void
    {
        $this->mua($this->chung, 'A01');
        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));

        $html = Livewire::test(ListKhachHang::class)->html();
        $this->assertMatchesRegularExpression('/translate="no"[^>]*>\\s*(<[^>]+>\\s*)*Khách Chung/u', $html);
        $this->assertMatchesRegularExpression('/translate="no"[^>]*>\\s*(<[^>]+>\\s*)*0912/u', $html);
    }

    public function test_ngoai_pham_vi_khong_tim_thay_va_thieu_quyen_bi_tu_choi(): void
    {
        $this->mua($this->noiKhac, 'B01');
        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));
        $this->get("/admin/khach-hang/{$this->noiKhac->id}")->assertNotFound();
        $this->get("/admin/khach-hang/{$this->noiKhac->id}/sua")->assertNotFound();

        $this->flushSession();
        $this->actingAs($this->lamViec('thungan.a01@example.com', 'A01'));
        $this->get('/admin/khach-hang')->assertForbidden();
    }

    public function test_trang_xem_co_diem_lich_su_va_gach_voi_don_noi_khac(): void
    {
        $donA = $this->mua($this->chung, 'A01', 'cho_xac_nhan');
        $donB = $this->mua($this->chung, 'B01');
        DB::table('chi_tiet_don_hang')->where('don_hang_id', $donB)->update(['bao_hanh_den' => '2027-12-20', 'don_gia' => 777_000]);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $this->chung->id, 'so_diem' => 1234, 'ly_do' => 'tich_diem', 'created_at' => now()]);
        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));

        $html = Livewire::test(ViewKhachHang::class, ['record' => $this->chung->id])
            ->assertSee(['0912345678', '1.234', 'DH'.str_pad((string) $donA, 6, '0', STR_PAD_LEFT), 'DH'.str_pad((string) $donB, 6, '0', STR_PAD_LEFT), '100.000', 'Còn bảo hành đến 20/12/2027'])
            // Don noi khac: khong tien; don chua xong: khong ghi bao hanh.
            ->assertDontSee(['777.000', 'Không bảo hành', 'gia_von'])
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->html();

        $this->assertStringContainsString('Tổng tiền: <strong>—</strong>', $html);
        $this->assertStringContainsString('Đơn giá: —', $html);
    }

    public function test_sua_bao_loi_dung_o_va_khoa_so_khi_co_tai_khoan(): void
    {
        $this->mua($this->chung, 'A01');
        $this->actingAs($this->lamViec('ql.a01@example.com', 'A01'));

        Livewire::test(EditKhachHang::class, ['record' => $this->chung->id])
            ->assertActionHidden(DeleteAction::class)
            ->fillForm(['so_dien_thoai' => '0100000002'])->call('save')
            ->assertHasFormErrors(['so_dien_thoai'])
            ->fillForm(['so_dien_thoai' => '123'])->call('save')
            ->assertHasFormErrors(['so_dien_thoai'])
            ->fillForm(['so_dien_thoai' => '0900000000', 'ten' => 'Tên Mới'])->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['0900000000', 'Tên Mới'], [$this->chung->refresh()->so_dien_thoai, $this->chung->ten]);

        $this->chung->forceFill(['tai_khoan_id' => User::factory()->create()->id])->save();
        Livewire::test(EditKhachHang::class, ['record' => $this->chung->id])
            ->assertFormFieldIsDisabled('so_dien_thoai')
            ->assertSee('tự xác minh số mới')
            ->fillForm(['ten' => 'Đổi Tên'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('0900000000', $this->chung->refresh()->so_dien_thoai);
    }

    public function test_chu_khong_xoa_duoc_khach_da_co_don(): void
    {
        $this->mua($this->chung, 'A01');
        $this->actingAs($this->lamViec('chu@example.com', 'DN'));

        Livewire::test(EditKhachHang::class, ['record' => $this->chung->id])
            ->callAction(DeleteAction::class)
            ->assertNotified(
                $this->chung->lyDoKhongXoa()
            );
        $this->assertModelExists($this->chung);

        Livewire::test(EditKhachHang::class, ['record' => $this->noiKhac->id])->callAction(DeleteAction::class);
        $this->assertModelMissing($this->noiKhac);
    }

    public function test_quyen_khai_mot_cho_voi_ten_cu_va_quan_ly_van_co(): void
    {
        $ten = ['ViewAny:KhachHang', 'View:KhachHang', 'Update:KhachHang', 'Delete:KhachHang'];

        $this->assertSame($ten, array_values(array_intersect($ten, FilamentShield::getResourcePermissions(KhachHangResource::class) ?? [])));
        $this->assertSame([], array_intersect($ten, array_keys((array) config('filament-shield.custom_permissions'))));
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->assertSame([true, true, true, false], array_map(fn (string $q): bool => $quanLy->can($q), $ten));
    }

    private function mua(KhachHang $khach, string $ma, string $trangThai = 'hoan_thanh'): int
    {
        $don = $this->don($ma, [[$this->may, 1]])->id;
        DB::table('don_hang')->where('id', $don)->update([
            'khach_hang_id' => $khach->id, 'trang_thai' => $trangThai,
            'hoan_thanh_luc' => $trangThai === 'hoan_thanh' ? '2026-12-20 03:00:00' : null,
        ]);

        return $don;
    }
}
