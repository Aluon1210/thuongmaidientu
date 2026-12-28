<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Livewire\TrangMuaHang;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\KiemDuyetNoiDung;
use App\Modules\NoiDung\Filament\Resources\DanhGia\DanhGiaResource;
use App\Modules\NoiDung\Filament\Resources\DanhGia\Pages\ListDanhGia;
use App\Modules\NoiDung\Models\DanhGia;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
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
use Tests\TestCase;

/** Bieu mau gui o trang san pham va man hinh duyet danh gia (the ND-06 muc 1, 2). Quy tac may chu: DanhGiaTest. */
class DanhGiaManHinhTest extends TestCase
{
    use RefreshDatabase;

    private const MA = 'iphone-17-256gb';

    private const EMAIL = 'bi.mat@example.com';

    private const DA_NHAN = 'Đã nhận đánh giá, chờ duyệt.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        DB::table('danh_gia')->delete();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_khach_vang_lai_gui_chua_hien_duyet_moi_hien_va_khong_lo_email(): void
    {
        $this->get(route('san-pham', self::MA))->assertOk()
            ->assertSee(['Chưa có đánh giá nào', 'Viết đánh giá', 'Tên của bạn sẽ hiện trên trang web, email thì không.']);

        $trang = $this->trang()->set(['noi_dung' => 'Máy chạy êm', 'ho_ten' => 'Khách Lẻ', 'email' => 'sai'])
            ->call('guiDanhGia')
            ->assertHasErrors(['so_sao', 'email'])->assertHasNoErrors(['ho_ten', 'noi_dung'])
            ->assertSee(['Vui lòng nhập số sao.', 'Email không đúng dạng email.'])
            ->assertSet('noi_dung', 'Máy chạy êm')
            ->set(['so_sao' => '4', 'email' => self::EMAIL])->call('guiDanhGia')
            ->assertHasNoErrors()->assertSee(self::DA_NHAN)->assertDontSee(self::EMAIL);
        $this->assertStringNotContainsString(self::EMAIL, (string) json_encode($trang->snapshot));

        $danhGia = DanhGia::query()->sole();
        $this->assertSame(['cho_duyet', 4, self::EMAIL], [$danhGia->trang_thai, $danhGia->so_sao, $danhGia->email]);
        $this->get(route('san-pham', self::MA))->assertDontSee('Máy chạy êm');

        $this->lamViec('chu@example.com', 'DN');
        $this->bang()->callAction(TestAction::make('duyet')->table($danhGia))->assertNotified('Đã duyệt, đánh giá hiện trên trang web.');
        $this->bang()->set('activeTab', 'da_duyet')
            ->callAction(TestAction::make('traLoi')->table($danhGia), ['tra_loi' => 'Cảm ơn bạn.'])->assertHasNoFormErrors()
            ->assertActionHidden(TestAction::make('traLoi')->table($danhGia));
        auth()->logout();

        $this->get(route('san-pham', self::MA))
            ->assertSee(['Máy chạy êm', 'Khách Lẻ', '4,0', '1 đánh giá', 'Cảm ơn bạn.'])
            ->assertDontSee([self::EMAIL, 'Chưa có đánh giá nào']);
    }

    public function test_khach_co_tai_khoan_khong_phai_nhap_ten_email_va_chi_gui_mot_lan(): void
    {
        $khach = User::factory()->create(['name' => 'Người Có Tài Khoản', 'email' => self::EMAIL]);
        $this->actingAs($khach);

        $trang = $this->trang()->assertSee('Người Có Tài Khoản')
            ->assertDontSeeHtml(['wire:model="ho_ten"', 'wire:model="email"'])->assertDontSee(self::EMAIL)
            ->set('so_sao', '5')->call('guiDanhGia')->assertHasNoErrors()->assertSee(self::DA_NHAN);
        $this->assertDatabaseHas('danh_gia', ['tai_khoan_id' => $khach->id, 'ho_ten' => 'Người Có Tài Khoản', 'trang_thai' => 'cho_duyet']);

        $trang->call('guiDanhGia');
        $this->trang()->set('so_sao', '3')->call('guiDanhGia')->assertSee('Bạn đã gửi đánh giá cho sản phẩm này rồi.')->assertDontSee(self::DA_NHAN);
        $this->assertSame(1, DanhGia::query()->count());
    }

    public function test_o_bay_duoc_tra_loi_nhu_da_nhan_nhung_khong_luu(): void
    {
        $this->trang()->assertSeeHtml('tabindex="-1" autocomplete="off"')
            ->set(['so_sao' => '5', 'ho_ten' => 'May', 'email' => self::EMAIL, 'trang_web' => 'http://rac'])
            ->call('guiDanhGia')->assertHasNoErrors()->assertSee(self::DA_NHAN);
        $this->assertSame(0, DanhGia::query()->count());
    }

    public function test_the_trang_thai_tu_choi_va_duyet_lai(): void
    {
        [$cho, $duyet, $tuChoi] = [$this->mot('cho_duyet'), $this->mot('da_duyet'), $this->mot('tu_choi')];
        $this->lamViec('chu@example.com', 'DN');

        $this->bang()->assertCanSeeTableRecords([$cho])->assertCanNotSeeTableRecords([$duyet, $tuChoi])->assertSee(self::EMAIL)
            ->callAction(TestAction::make('tuChoi')->table($cho))->assertNotified('Đã từ chối, đánh giá không hiện trên trang web.')
            ->assertCanNotSeeTableRecords([$cho])
            ->set('activeTab', 'tu_choi')->assertCanSeeTableRecords([$cho, $tuChoi])
            ->assertActionHidden(TestAction::make('tuChoi')->table($cho))->assertActionHidden(TestAction::make('traLoi')->table($cho))
            ->callAction(TestAction::make('duyet')->table($cho))
            ->set('activeTab', 'tat_ca')->assertCanSeeTableRecords([$cho, $duyet, $tuChoi])
            ->assertActionHidden(TestAction::make('duyet')->table($cho));
        $this->assertSame('da_duyet', $cho->refresh()->trang_thai);
    }

    public function test_nguoi_khac_vua_xu_ly_thi_bao_ro_thay_vi_im_lang(): void
    {
        $danhGia = $this->mot('cho_duyet');
        $chu = $this->lamViec('chu@example.com', 'DN');
        $dong = ['table' => true, 'recordKey' => (string) $danhGia->id];

        $bang = $this->bang();
        app(KiemDuyetNoiDung::class)->duyet($chu, $danhGia);
        $bang->call('mountAction', 'duyet', [], $dong)->assertNotified($this->daXuLy($chu));

        $bang = $this->bang()->set('activeTab', 'da_duyet')->mountAction(TestAction::make('traLoi')->table($danhGia));
        app(KiemDuyetNoiDung::class)->traLoi($chu, $danhGia, 'Người thứ nhất');
        $bang->fillForm(['tra_loi' => 'Người thứ hai'])->callMountedAction();
        $this->assertSame(['mountedActions.0.data.tra_loi' => ['Nội dung này đã được trả lời.']], $bang->errors()->toArray());
        $this->assertSame('Người thứ nhất', $danhGia->refresh()->tra_loi);
    }

    public function test_hai_nguoi_cung_xu_ly_chi_luot_dau_co_tac_dung(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');

        // Ca hai cung thay "cho duyet"; nguoi kia bam truoc, nguoi nay bam nut nguoc lai.
        foreach ([['duyet', 'tuChoi', 'da_duyet'], ['tuChoi', 'duyet', 'tu_choi']] as [$truoc, $sau, $con]) {
            $danhGia = $this->mot('cho_duyet');
            $bang = $this->bang()->assertSeeHtml('\\u0022thay\\u0022:\\u0022cho_duyet\\u0022');
            app(KiemDuyetNoiDung::class)->{$truoc}($chu, DanhGia::query()->findOrFail($danhGia->id));
            $bang->call('mountAction', $sau, ['thay' => 'cho_duyet'], ['table' => true, 'recordKey' => (string) $danhGia->id])
                ->assertNotified($this->daXuLy($chu));
            $this->assertSame($con, $danhGia->refresh()->trang_thai);
        }
    }

    public function test_san_pham_bi_go_luc_dang_mo_trang_thi_bao_thay_vi_404(): void
    {
        $dienDu = ['so_sao' => '5', 'ho_ten' => 'A', 'email' => self::EMAIL];
        foreach ([$dienDu, [], $dienDu + ['trang_web' => 'http://rac']] as $duLieu) {
            DB::table('san_pham')->where('duong_dan', self::MA)->update(['trang_thai' => 'da_dang']);
            $trang = $this->trang()->set($duLieu);
            DB::table('san_pham')->where('duong_dan', self::MA)->update(['trang_thai' => 'ban_nhap']);

            $trang->call('guiDanhGia')->assertRedirect(route('cua-hang'));
            $this->assertSame('Sản phẩm này không còn bán, không gửi được đánh giá.', session('khong_con_ban'));
        }
        $this->assertSame(0, DanhGia::query()->count());
        $this->get(route('cua-hang'))->assertOk()->assertSee('Sản phẩm này không còn bán');
    }

    public function test_thao_tac_khi_san_pham_het_ban_thi_sang_cua_hang_va_khong_them_vao_gio(): void
    {
        $bienThe = (int) DB::table('bien_the')
            ->where('san_pham_id', DB::table('san_pham')->where('duong_dan', self::MA)->value('id'))->value('id');
        $thaoTac = [
            fn (Testable $t) => $t->set('bt', (string) $bienThe),
            fn (Testable $t) => $t->call('muaNgay'),
            fn (Testable $t) => $t->call('themVaoGio', self::MA),
            fn (Testable $t) => $t->call('themBienThe', $bienThe),
            fn (Testable $t) => $t->call('dongChon'),
        ];
        $go = [['trang_thai' => 'ban_nhap'], ['dang_hoat_dong' => false]];

        foreach ($go as $thayDoi) {
            foreach ($thaoTac as $lam) {
                DB::table('san_pham')->where('duong_dan', self::MA)->update(['trang_thai' => 'da_dang', 'dang_hoat_dong' => true]);
                session()->forget('khong_con_ban');
                $trang = $this->trang();
                DB::table('san_pham')->where('duong_dan', self::MA)->update($thayDoi);

                $lam($trang)->assertRedirect(route('cua-hang'));
                $this->assertSame('Sản phẩm này không còn bán.', session('khong_con_ban'));
                $this->assertSame(0, GioHang::tongSoLuong());
            }
        }
        // Mo trang lan dau van la 404 cho may tim kiem.
        $this->get(route('san-pham', self::MA))->assertNotFound();
    }

    private function daXuLy(User $nguoi): string
    {
        return 'Đánh giá này đã được '.$nguoi->name.' xử lý trước đó. Tải lại để xem trạng thái mới.';
    }

    public function test_chi_nguoi_co_quyen_o_don_vi_goc_mo_duoc(): void
    {
        $diaChi = DanhGiaResource::getUrl();
        foreach ([['ketoan@example.com', 'DN'], ['ql.a01@example.com', 'A01']] as [$email, $ma]) {
            $this->lamViec($email, $ma);
            $this->get($diaChi)->assertForbidden();
        }

        $quyen = ['ViewAny:DanhGia', 'View:DanhGia', 'Update:DanhGia', 'Delete:DanhGia'];
        $this->assertSame($quyen, array_values(array_intersect($quyen, FilamentShield::getResourcePermissions(DanhGiaResource::class) ?? [])));
        $this->assertSame([], array_intersect($quyen, array_keys((array) config('filament-shield.custom_permissions'))));

        // Co quyen nhung dang lam o cua hang thi van bi tu choi; chi duoc xem thi khong co nut.
        $danhGia = $this->mot('cho_duyet');
        foreach (['Kế toán', 'Quản lý'] as $vaiTro) {
            Role::findByName($vaiTro, 'web')->givePermissionTo(Permission::findOrCreate('ViewAny:DanhGia', 'web'));
        }
        $this->lamViec('ql.a01@example.com', 'A01');
        $this->get($diaChi)->assertForbidden();
        $this->lamViec('ketoan@example.com', 'DN');
        $this->get($diaChi)->assertOk()->assertSee('Khách Lẻ');
        $this->bang()->call('mountAction', 'duyet', [], ['table' => true, 'recordKey' => (string) $danhGia->id]);
        $this->assertSame('cho_duyet', $danhGia->refresh()->trang_thai);
    }

    /** @return Testable<TrangMuaHang> */
    private function trang(): Testable
    {
        return Livewire::test('pages::san-pham', ['duongDan' => self::MA]);
    }

    /** @return Testable<ListDanhGia> */
    private function bang(): Testable
    {
        return Livewire::test(ListDanhGia::class);
    }

    private function mot(string $trangThai): DanhGia
    {
        $id = DB::table('danh_gia')->insertGetId([
            'san_pham_id' => DB::table('san_pham')->where('duong_dan', self::MA)->value('id'), 'ho_ten' => 'Khách Lẻ',
            'email' => self::EMAIL, 'so_sao' => 4, 'trang_thai' => $trangThai, 'created_at' => now(),
        ]);

        return DanhGia::query()->findOrFail($id);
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
