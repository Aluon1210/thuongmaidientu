<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\GuiBinhLuan;
use App\Modules\NoiDung\Actions\KiemDuyetNoiDung;
use App\Modules\NoiDung\Filament\Resources\BinhLuan\BinhLuanResource;
use App\Modules\NoiDung\Filament\Resources\BinhLuan\Pages\ListBinhLuan;
use App\Modules\NoiDung\Filament\Resources\DanhGia\DanhGiaResource;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\BinhLuan;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Gui, duyet, tra loi binh luan duoi tin tuc (the ND-07). Phan dung chung voi danh gia: DanhGiaTest, DanhGiaManHinhTest. */
class BinhLuanTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'bi.mat@example.com';

    private const DA_NHAN = 'Đã nhận bình luận, chờ duyệt.';

    private BaiViet $bai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->bai = $this->bai('tin-thu');
    }

    public function test_khach_vang_lai_gui_duyet_moi_hien_tra_loi_mot_lan_va_khong_lo_email(): void
    {
        $diaChi = route('tin-tuc.bai', 'tin-thu');
        $this->get($diaChi)->assertOk()->assertSee(['Chưa có bình luận nào.', 'Viết bình luận', 'Tên của bạn sẽ hiện trên trang web, email thì không.']);

        $trang = $this->oGui()->set(['noi_dung' => ' ', 'ho_ten' => 'Khách Lẻ', 'email' => 'sai'])->call('gui')
            ->assertHasErrors(['noi_dung', 'email'])->assertHasNoErrors('ho_ten')
            ->set(['noi_dung' => '<script>alert(1)</script> Bài hay', 'email' => ' Bi.Mat@Example.com '])->call('gui')
            ->assertHasNoErrors()->assertSee(self::DA_NHAN);
        $this->assertStringNotContainsStringIgnoringCase(self::EMAIL, (string) json_encode($trang->snapshot));

        $binhLuan = BinhLuan::query()->sole();
        $this->assertSame(['cho_duyet', null, self::EMAIL], [$binhLuan->trang_thai, $binhLuan->tai_khoan_id, $binhLuan->email]);
        $this->get($diaChi)->assertDontSee('Bài hay');

        $this->lamViec('chu@example.com', 'DN');
        $this->bang()->assertSee(['Bai tin-thu', self::EMAIL])
            ->callAction(TestAction::make('duyet')->table($binhLuan))->assertNotified('Đã duyệt, bình luận hiện trên trang web.')
            ->set('activeTab', 'da_duyet')
            ->callAction(TestAction::make('traLoi')->table($binhLuan), ['tra_loi' => 'Cảm ơn bạn.'])->assertHasNoFormErrors()
            ->assertActionHidden(TestAction::make('traLoi')->table($binhLuan));
        $binhLuan->refresh();
        $this->assertStringNotContainsString(self::EMAIL, (string) json_encode([$binhLuan, Activity::query()->where('subject_type', 'binh_luan')->get()]));
        $this->assertSame(2, Activity::query()->where('subject_type', 'binh_luan')->count());
        auth()->logout();

        $this->get($diaChi)->assertSee(['Bài hay', 'Khách Lẻ', 'Cảm ơn bạn.'])
            ->assertDontSee([self::EMAIL, 'Chưa có bình luận nào.'])->assertDontSee('<script>alert(1)', false);

        $this->lamViec('chu@example.com', 'DN');
        $this->bang()->set('activeTab', 'da_duyet')->callAction(TestAction::make('tuChoi')->table($binhLuan));
        $this->get($diaChi)->assertDontSee('Bài hay');
    }

    public function test_khach_co_tai_khoan_dung_ten_tai_khoan_va_gui_duoc_nhieu_lan(): void
    {
        $khach = User::factory()->create(['name' => 'Người Có Tài Khoản', 'email' => self::EMAIL]);
        $this->actingAs($khach);

        foreach (['Một', 'Hai'] as $noiDung) {
            $this->oGui()->assertSee('Người Có Tài Khoản')->assertDontSee(self::EMAIL)->assertDontSeeHtml('wire:model="email"')
                ->set(['noi_dung' => $noiDung, 'ho_ten' => 'Giả mạo'])->call('gui')->assertHasNoErrors()->assertSee(self::DA_NHAN);
        }
        $this->assertSame(2, BinhLuan::query()->where(['tai_khoan_id' => $khach->id, 'ho_ten' => 'Người Có Tài Khoản', 'trang_thai' => 'cho_duyet'])->count());
    }

    public function test_trang_tinh_va_bai_chua_hien_bi_tu_choi_va_xem_truoc_khong_co_bieu_mau(): void
    {
        $xoa = $this->bai('da-xoa');
        $xoa->delete();
        foreach ([
            $this->bai('trang-tinh', ['loai' => 'trang']), $this->bai('nhap', ['trang_thai' => 'ban_nhap']),
            $this->bai('hen-gio', ['dang_luc' => now()->addHour()]), $xoa,
        ] as $bai) {
            $this->assertSame(['Bài này không nhận bình luận.'], $this->loi($bai->id)['binh_luan'] ?? null, $bai->duong_dan);
        }
        $this->assertSame(0, BinhLuan::query()->count());

        $trang = $this->bai('chinh-sach', ['loai' => 'trang']);
        $this->view('tin-tuc.bai', ['bai' => $trang, 'seo' => null])->assertDontSee('Viết bình luận');
        $this->view('tin-tuc.bai', ['bai' => $this->bai, 'seo' => null, 'xemTruoc' => true])->assertDontSee('Viết bình luận');
    }

    public function test_o_bay_va_gioi_han_so_lan(): void
    {
        $this->oGui()->set(['noi_dung' => 'Rác', 'ho_ten' => 'May', 'email' => self::EMAIL, 'trang_web' => 'http://rac'])
            ->call('gui')->assertHasNoErrors()->assertSee(self::DA_NHAN);
        $this->assertSame(0, BinhLuan::query()->count());

        foreach (range(1, 5) as $lan) {
            $this->assertSame([], $this->loi($this->bai->id));
        }
        $this->assertStringContainsString('quá nhiều lần', $this->loi($this->bai->id)['binh_luan'][0]);
        $this->assertSame(5, BinhLuan::query()->count());
    }

    public function test_quyen_rieng_voi_danh_gia_va_chi_o_don_vi_goc(): void
    {
        $quyen = ['ViewAny:BinhLuan', 'View:BinhLuan', 'Update:BinhLuan', 'Delete:BinhLuan'];
        $this->assertSame($quyen, array_values(array_intersect($quyen, FilamentShield::getResourcePermissions(BinhLuanResource::class) ?? [])));

        $this->assertSame([], $this->loi($this->bai->id));
        $binhLuan = BinhLuan::query()->sole();
        [$danhGia, $diaChi] = [DanhGiaResource::getUrl(), BinhLuanResource::getUrl()];

        // Chi co quyen danh gia: mo duoc danh gia, khong mo duoc binh luan.
        $this->cap('Kế toán', ['ViewAny:DanhGia', 'Update:DanhGia']);
        $keToan = $this->lamViec('ketoan@example.com', 'DN');
        $this->get($danhGia)->assertOk()->assertDontSee($diaChi);
        $this->get($diaChi)->assertForbidden();
        $this->assertFalse($keToan->can('update', $binhLuan));

        // Chu thay hai the chuyen, menu chi mot muc.
        $this->lamViec('chu@example.com', 'DN');
        $this->get($danhGia)->assertOk()->assertSee($diaChi)->assertSee('Đánh giá, bình luận');
        $this->assertFalse(BinhLuanResource::shouldRegisterNavigation());

        // Chi co quyen binh luan: co muc menu rieng, duyet duoc o goc, khong duoc o cua hang.
        Role::findByName('Kế toán', 'web')->revokePermissionTo(['ViewAny:DanhGia', 'Update:DanhGia']);
        foreach (['Kế toán', 'Quản lý'] as $vaiTro) {
            $this->cap($vaiTro, ['ViewAny:BinhLuan', 'Update:BinhLuan']);
        }
        $this->lamViec('ql.a01@example.com', 'A01');
        $this->get($diaChi)->assertForbidden();
        $keToan = $this->lamViec('ketoan@example.com', 'DN');
        $this->assertTrue(BinhLuanResource::shouldRegisterNavigation());
        $this->get($diaChi)->assertOk()->assertSee('Khách Lẻ');
        $this->get($danhGia)->assertForbidden();
        app(KiemDuyetNoiDung::class)->duyet($keToan, $binhLuan);
        $this->assertSame('da_duyet', $binhLuan->trang_thai);
    }

    /** @return array<string, array<int, string>> */
    private function loi(int $bai): array
    {
        try {
            app(GuiBinhLuan::class)->handle(null, $bai, ['noi_dung' => 'Hay', 'ho_ten' => 'Khách Lẻ', 'email' => self::EMAIL], '10.0.0.9');
        } catch (ValidationException $loi) {
            return $loi->errors();
        }

        return [];
    }

    /** @param  list<string>  $quyen */
    private function cap(string $vaiTro, array $quyen): void
    {
        Role::findByName($vaiTro, 'web')->givePermissionTo(array_map(fn (string $q) => Permission::findOrCreate($q, 'web'), $quyen));
    }

    /** @return Testable<Component> */
    private function oGui(): Testable
    {
        return Livewire::test('binh-luan', ['baiViet' => $this->bai->id]);
    }

    /** @return Testable<ListBinhLuan> */
    private function bang(): Testable
    {
        return Livewire::test(ListBinhLuan::class);
    }

    /** @param  array<string, mixed>  $them */
    private function bai(string $duongDan, array $them = []): BaiViet
    {
        $bai = new BaiViet($them + ['loai' => 'bai_viet', 'tieu_de' => 'Bai '.$duongDan, 'duong_dan' => $duongDan, 'noi_dung' => '<p>Tin</p>', 'trang_thai' => 'da_dang', 'dang_luc' => now()->subMinute()]);
        $bai->nguoi_viet_id = (int) User::query()->value('id');
        $bai->save();

        return $bai;
    }

    private function lamViec(string $email, string $ma): User
    {
        $nguoi = User::query()->where('email', $email)->sole()->workAt(OrgUnit::query()->where('code', $ma)->sole());
        // Phien cu giu dau mat khau cua nguoi truoc.
        $this->flushSession();
        $this->actingAs($nguoi);

        return $nguoi;
    }
}
