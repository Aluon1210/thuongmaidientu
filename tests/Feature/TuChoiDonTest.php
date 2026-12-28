<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ListDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ViewDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Notifications\ThuChuyenCuaHang;
use App\Modules\DonTrucTuyen\Notifications\ThuTinhTrangDon;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Cua hang tu choi nhan don, don tu sang cua hang gan ke tiep (the WEB-12).
 * Khach o ngay A02; A01 va B02 du hang, trong vung giao.
 */
class TuChoiDonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private DonHang $don;

    private User $khach;

    private User $chu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->chuanBiHang();
        foreach (['A01', 'B02'] as $ma) {
            DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
        }
        $this->khach = User::factory()->create();
        $this->don = $this->don('A02', [[$this->op, 2]]);
        DB::table('don_hang')->where('id', $this->don->id)->update(['nguoi_tao_id' => $this->khach->id]);
        $this->don->refresh();
        $this->chu = $this->lamViec('chu@example.com', 'DN');
    }

    public function test_tu_choi_lan_luot_qua_ba_cua_hang_roi_huy_va_khach_nhan_mot_thu_huy(): void
    {
        Notification::fake();
        $daQua = [(int) $this->don->don_vi_id];

        foreach ([1, 2] as $lan) {
            $this->xuLy()->tuChoiNhan($this->don->refresh(), $this->chu, 'Bận');
            $this->don->refresh();
            $this->assertSame('cho_xac_nhan', $this->don->trang_thai);
            $this->assertNotContains((int) $this->don->don_vi_id, $daQua);
            $daQua[] = (int) $this->don->don_vi_id;
            // Chuyen tay cung khong ve duoc cua hang da tu choi.
            $this->assertSame([], array_intersect($daQua, array_column($this->xuLy()->cuaHangNhanDuoc($this->don, $this->chu), 'id')));
        }
        $this->assertEqualsCanonicalizing([$this->donVi('A02'), $this->donVi('A01'), $this->donVi('B02')], $daQua);
        Notification::assertSentToTimes($this->khach, ThuChuyenCuaHang::class, 2);
        Notification::assertSentTo(User::query()->where('email', 'ql.a01@example.com')->firstOrFail(), ThuChuyenCuaHang::class);

        $this->xuLy()->tuChoiNhan($this->don, $this->chu, 'Bận');

        $this->assertSame(['da_huy', 'Không cửa hàng nào nhận được đơn'], [$this->don->refresh()->trang_thai, $this->don->ly_do_huy]);
        Notification::assertSentToTimes($this->khach, ThuTinhTrangDon::class, 1);
        $this->assertSame($daQua, XuLyDonHang::lanTuChoi($this->don)->map(fn ($a): int => $a->properties['old']['don_vi_id'])->all());
        $this->assertSame(['Bận'], XuLyDonHang::lanTuChoi($this->don)->pluck('properties.attributes.ly_do')->unique()->all());
    }

    public function test_don_tra_truoc_bi_huy_vao_danh_sach_can_hoan_tien(): void
    {
        DB::table('ton_kho')->whereIn('don_vi_id', [$this->donVi('A01'), $this->donVi('B02')])->delete();
        DB::table('thanh_toan')->where('don_hang_id', $this->don->id)->update(['hinh_thuc' => 'chuyen_khoan', 'trang_thai' => 'da_thanh_toan']);

        $this->xuLy()->tuChoiNhan($this->don, $this->chu, 'Hết hàng');

        $this->assertSame('da_huy', $this->don->refresh()->trang_thai);
        $this->assertTrue($this->don->choHoan());
    }

    public function test_bam_lan_hai_tren_man_hinh_cu_khong_co_tac_dung(): void
    {
        $cu = DonHang::query()->findOrFail($this->don->id);
        $this->xuLy()->tuChoiNhan($this->don, $this->chu, 'Bận');

        try {
            $this->xuLy()->tuChoiNhan($cu, $this->chu, 'Bận');
            $this->fail('Phai tu choi.');
        } catch (ValidationException $loi) {
            $this->assertStringContainsString('đã được chuyển', $loi->getMessage());
        }
        $this->assertCount(1, XuLyDonHang::lanTuChoi($this->don));
    }

    public function test_may_chu_thu_hong_thi_don_van_chuyen(): void
    {
        config(['queue.default' => 'sync', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        $this->xuLy()->tuChoiNhan($this->don, $this->chu, 'Bận');

        $this->assertNotSame($this->donVi('A02'), (int) $this->don->refresh()->don_vi_id);
    }

    public function test_nhan_vien_cua_hang_khac_goi_thang_bi_tu_choi_va_bat_buoc_ly_do(): void
    {
        try {
            $this->xuLy()->tuChoiNhan($this->don, $this->lamViec('ql.a01@example.com', 'A01'), 'Bận');
            $this->fail('Phai bi chan.');
        } catch (AuthorizationException) {
        }

        try {
            $this->xuLy()->tuChoiNhan($this->don, $this->lamViec('chu@example.com', 'DN'), '   ');
            $this->fail('Phai bat buoc ly do.');
        } catch (ValidationException) {
        }
        $this->assertSame($this->donVi('A02'), (int) $this->don->refresh()->don_vi_id);
    }

    public function test_nut_tu_choi_o_danh_sach_va_trang_chi_tiet(): void
    {
        $this->actingAs($this->chu);
        $nut = TestAction::make('tuChoi')->table($this->don);
        // Man hinh mo san tu truoc khi don chuyen.
        $cu = Livewire::test(ListDonHang::class);

        Livewire::test(ListDonHang::class)
            ->mountAction($nut)
            ->assertMountedActionModalSee('Đơn sẽ chuyển sang')
            ->fillForm(['ly_do' => ''])->callMountedAction()->assertHasFormErrors(['ly_do'])
            ->fillForm(['ly_do' => 'Máy quẹt hỏng'])->callMountedAction()->assertHasNoFormErrors()
            ->assertNotified();
        $noiHai = (int) $this->don->refresh()->don_vi_id;
        $this->assertNotSame($this->donVi('A02'), $noiHai);

        // Dong ve tu truoc khi don chuyen: khong tu choi tiep cua hang moi.
        $cu->callAction($nut, ['ly_do' => 'Bận'])->assertNotified('Đơn đã được chuyển sang cửa hàng khác.');
        $this->assertSame($noiHai, (int) $this->don->refresh()->don_vi_id);

        Livewire::test(ViewDonHang::class, ['record' => $this->don->id])
            ->assertSee(['Cửa hàng đã từ chối', 'Máy quẹt hỏng'])
            ->callAction('tuChoi', ['ly_do' => 'Bận'])
            ->assertHasNoFormErrors();
        $this->assertNotSame($noiHai, (int) $this->don->refresh()->don_vi_id);
    }

    public function test_quan_ly_cua_hang_tu_choi_thi_don_ra_khoi_pham_vi_ma_man_hinh_khong_loi(): void
    {
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->actingAs($quanLy);
        [$mot, $hai] = [$this->don('A01', [[$this->op, 1]]), $this->don('A01', [[$this->op, 1]])];

        Livewire::test(ViewDonHang::class, ['record' => $mot->id])
            ->callAction('tuChoi', ['ly_do' => 'Bận'])
            ->assertNotified()
            ->assertRedirect(DonHangResource::getUrl('index'));
        Livewire::test(ListDonHang::class)
            ->callAction(TestAction::make('tuChoi')->table($hai), ['ly_do' => 'Bận'])
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$hai]);

        foreach ([$mot, $hai] as $don) {
            $this->assertNotSame($this->donVi('A01'), (int) $don->refresh()->don_vi_id);
        }
    }

    private function xuLy(): XuLyDonHang
    {
        return app(XuLyDonHang::class);
    }
}
