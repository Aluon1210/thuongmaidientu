<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\Nen\Actions\ChamCong;
use App\Modules\Nen\Filament\Pages\BangCongNhanVien;
use App\Modules\Nen\Models\ChamCong as Luot;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\BangCong;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cham cong: vao lam, tan lam, bang cong thang, quan ly sua gio. Hai may cung bam: xem GhiKhoCungLucTest.
 */
class ChamCongTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->travelTo('2026-12-24 01:00:00'); // 08:00 gio VN
    }

    public function test_vao_roi_tan_o_trang_tai_khoan_va_xem_bang_cong(): void
    {
        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');

        $trang = Livewire::actingAs($thuNgan)->test('pages::tai-khoan')->assertSeeInOrder(['Vào làm ở', 'Cửa hàng A01'])
            ->call('vaoLam')->assertHasNoErrors()->assertSee('Đã vào làm ở Cửa hàng A01 - Hoàn Kiếm lúc 08:00.')->assertSee('Tan làm')->assertDontSee('Vào làm ở');

        $trang->call('vaoLam')->assertHasErrors('cham_cong')->assertSee('Bạn đang làm ở Cửa hàng A01 - Hoàn Kiếm từ 08:00 24/12.');
        $this->assertSame(1, Luot::query()->count());

        $this->travelTo('2026-12-24 10:00:00');
        $trang->call('tanLam')->assertHasNoErrors()->assertSee('Lượt này 9 giờ.')->assertSee(['Vào làm ở', 'Cửa hàng A01']);
        $trang->call('tanLam')->assertHasErrors('cham_cong');

        $luot = Luot::query()->sole();
        $this->assertSame(['127.0.0.1', '127.0.0.1', $this->donVi('A01')], [$luot->ip_vao, $luot->ip_ra, $luot->don_vi_id]);

        $this->get(route('cham-cong', ['thang' => '2026-12', 'nhan-vien' => 1]))->assertOk()
            ->assertSeeInOrder(['24/12', 'Cửa hàng A01', '08:00', '17:00', '9 giờ', '1 ngày', '9 giờ']);
        $this->get(route('cham-cong', ['thang' => '2026-11']))->assertSee('Tháng này chưa có lượt chấm công.');
        $this->get(route('cham-cong', ['thang' => 'xyz']))->assertOk()->assertSee('24/12');
    }

    public function test_khach_nguoi_bi_khoa_va_don_vi_ngung_thi_khong_cham_duoc(): void
    {
        $khach = User::factory()->create();
        $this->assertTuChoi('không có phân công', fn () => app(ChamCong::class)->vao($khach, null));
        $this->actingAs($khach)->get(route('cham-cong'))->assertNotFound();

        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');
        // Bi khoa sau khi trang da nap: doc lai trong giao dich.
        DB::table('users')->where('id', $thuNgan->id)->update(['is_active' => false]);
        $this->assertTuChoi('không có phân công', fn () => app(ChamCong::class)->vao($thuNgan, null));

        DB::table('users')->where('id', $thuNgan->id)->update(['is_active' => true]);
        DB::table('org_units')->where('code', 'A01')->update(['is_active' => false]);
        $this->assertTuChoi('không có phân công', fn () => app(ChamCong::class)->vao($this->nguoi('thungan.a01@example.com', 'A01'), null));
        $this->assertSame(0, Luot::query()->count());
    }

    public function test_cham_cong_tach_khoi_ca_lam(): void
    {
        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');
        app(CaLamViec::class)->mo($thuNgan, 0);
        $this->assertSame(0, Luot::query()->count());

        app(ChamCong::class)->vao($thuNgan, null);
        app(ChamCong::class)->ra($thuNgan, null);
        $this->assertNotNull(app(CaLamViec::class)->dangMo($thuNgan));
    }

    public function test_bang_cong_thang_theo_gio_viet_nam(): void
    {
        $id = $this->nguoi('thungan.a01@example.com', 'A01')->id;
        $this->luot($id, '2026-11-30 16:59:59', '2026-11-30 20:00:00'); // 23:59 ngay 30/11: thang truoc
        $this->luot($id, '2026-11-30 17:00:00', '2026-11-30 19:30:00'); // 00:00 ngay 01/12
        $this->luot($id, '2026-12-01 15:00:00', '2026-12-01 23:00:00'); // 22:00 ngay 01/12 den 06:00 ngay 02/12: van la ngay 01
        $this->luot($id, '2026-12-31 16:59:59', '2026-12-31 18:00:29'); // 23:59 ngay 31/12 den 01:00: hien 61 phut
        $this->luot($id, '2026-12-20 01:00:00', null);

        $cong = BangCong::thang($id, '2026-12');

        $this->assertCount(4, $cong['luot']);
        $this->assertSame([2, 150 + 480 + 61], [$cong['so_ngay'], $cong['so_phut']]);
        $this->assertSame('11 giờ 31 phút', BangCong::gio($cong['so_phut']));
    }

    public function test_quan_ly_sua_gio_co_nhat_ky(): void
    {
        $thuNgan = $this->nguoi('thungan.a01@example.com', 'A01');
        $luot = $this->luot($thuNgan->id, '2026-12-23 01:00:00', null);
        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');

        Livewire::actingAs($quanLy)->test(BangCongNhanVien::class)->assertCanSeeTableRecords([$luot])->assertSee('Chưa tan')
            ->callAction(TestAction::make('suaGio')->table($luot), ['vao_luc' => '2026-12-23 08:00', 'ra_luc' => '2026-12-23 07:00', 'ly_do' => 'Quên bấm tan làm'])
            ->assertHasFormErrors(['ra_luc'])
            ->setActionData(['ra_luc' => '2026-12-23 17:30'])->callMountedAction()->assertHasNoFormErrors();

        $this->assertSame('2026-12-23 10:30:00', $luot->refresh()->ra_luc->toDateTimeString());
        $nhatKy = DB::table('activity_log')->where('event', 'sua_gio')->sole();
        $noiDung = json_decode($nhatKy->properties, true);
        $this->assertSame([$quanLy->id, 'Quên bấm tan làm', null], [(int) $nhatKy->causer_id, $noiDung['ly_do'], $noiDung['old']['ra_luc']]);
        $this->assertStringStartsWith('2026-12-23T10:30:00', $noiDung['attributes']['ra_luc']);
    }

    public function test_sua_gio_sai_thi_khong_doi(): void
    {
        $nguoi = $this->nguoi('thungan.a01@example.com', 'A01')->id;
        $sang = $this->luot($nguoi, '2026-12-23 01:00:00', '2026-12-23 05:00:40');
        $chieu = $this->luot($nguoi, '2026-12-23 05:00:45', '2026-12-23 10:00:00');
        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');
        $sua = fn (Luot $l, string $vao, ?string $ra, string $lyDo = 'Bấm nhầm') => app(ChamCong::class)
            ->sua($quanLy, $l->id, CarbonImmutable::parse($vao), $ra ? CarbonImmutable::parse($ra) : null, $lyDo);

        $this->assertTuChoi('lý do', fn () => $sua($sang, '2026-12-23 01:00', '2026-12-23 04:00', '  a '));
        $this->assertTuChoi('sau giờ vào', fn () => $sua($sang, '2026-12-23 04:00', '2026-12-23 04:00'));
        $this->assertTuChoi('Nhập giờ về', fn () => $sua($sang, '2026-12-23 01:00', null));
        $this->assertTuChoi('tương lai', fn () => $sua($chieu, '2026-12-23 06:00', '2026-12-24 02:00'));
        $this->assertTuChoi('Trùng giờ', fn () => $sua($sang, '2026-12-23 01:00', '2026-12-23 06:00'));
        $this->assertTuChoi('Trùng giờ', fn () => $sua($chieu, '2026-12-23 00:30', '2026-12-23 10:00'));
        $this->assertSame(0, DB::table('activity_log')->where('event', 'sua_gio')->count());

        // O nhap chi co phut: hai luot sat nhau trong cung phut van sua duoc gio ve.
        $sua($chieu, '2026-12-23 05:00', '2026-12-23 11:00');
        $this->assertSame('2026-12-23 05:00:45', $chieu->refresh()->vao_luc->toDateTimeString());

        // Luot chua tan chong moi luot sau no.
        $mo = $this->luot($nguoi, '2026-12-24 00:00:00', null);
        $this->assertTuChoi('Trùng giờ', fn () => $sua($mo, '2026-12-23 08:00', null));
        $sua($mo, '2026-12-23 23:00', null);
        $this->assertNull($mo->refresh()->ra_luc);
    }

    public function test_pham_vi_quan_ly_o_danh_sach_va_tung_luot(): void
    {
        $a01 = $this->luot($this->nguoi('thungan.a01@example.com', 'A01')->id, '2026-12-23 01:00:00', '2026-12-23 10:00:00');
        $nguoiB = User::factory()->create(['name' => 'Người B02']);
        $nguoiB->assignments()->create(['org_unit_id' => $this->donVi('B02'), 'role_id' => DB::table('roles')->where('name', 'Thu ngân')->value('id')]);
        $b02 = $this->luot($nguoiB->id, '2026-12-23 01:00:00', '2026-12-23 10:00:00');
        $quanLy = $this->nguoi('ql.a01@example.com', 'A01');
        $cuaQuanLy = $this->luot($quanLy->id, '2026-12-23 01:00:00', '2026-12-23 10:00:00');

        $this->actingAs($quanLy)->get(BangCongNhanVien::getUrl(['nhan-vien' => $a01->nhan_vien_id]))->assertOk()->assertSee('1 ngày')->assertDontSee('Người B02');
        $this->get(BangCongNhanVien::getUrl(['nhan-vien' => $nguoiB->id]))->assertForbidden();
        Livewire::test(BangCongNhanVien::class)->assertCanSeeTableRecords([$a01, $cuaQuanLy])->assertCanNotSeeTableRecords([$b02])
            ->assertActionVisible(TestAction::make('suaGio')->table($a01))
            ->assertActionHidden(TestAction::make('suaGio')->table($cuaQuanLy))
            ->set('nhanVien', (string) $nguoiB->id)->assertForbidden();

        foreach ([[$quanLy, $b02], [$quanLy, $cuaQuanLy], [$this->nguoi('thungan.a01@example.com', 'A01'), $a01], [$this->nguoi('ql.a01@example.com', 'A02'), $a01]] as [$ai, $luot]) {
            try {
                app(ChamCong::class)->sua($ai, $luot->id, CarbonImmutable::parse('2026-12-23 02:00'), CarbonImmutable::parse('2026-12-23 09:00'), 'Thử sửa');
                $this->fail('Phải bị từ chối.');
            } catch (AuthorizationException) {
                $this->assertSame('2026-12-23 01:00:00', $luot->refresh()->vao_luc->toDateTimeString());
            }
        }

        $this->flushSession();
        $this->actingAs($this->nguoi('thungan.a01@example.com', 'A01'))->get(BangCongNhanVien::getUrl())->assertForbidden();
    }

    public function test_chu_thay_ca_nguoi_da_nghi_nhung_khong_tu_sua_gio_minh(): void
    {
        $daNghi = User::factory()->create();
        $luot = $this->luot($daNghi->id, '2026-12-23 01:00:00', '2026-12-23 10:00:00');
        $chu = $this->nguoi('chu@example.com');
        $cuaChu = $this->luot($chu->id, '2026-12-23 01:00:00', null);

        Livewire::actingAs($chu)->test(BangCongNhanVien::class)->assertCanSeeTableRecords([$luot, $cuaChu])
            ->set('nhanVien', (string) $daNghi->id)->assertOk()->assertCanNotSeeTableRecords([$cuaChu])->assertSee('9 giờ');

        $this->expectException(AuthorizationException::class);
        app(ChamCong::class)->sua($chu, $cuaChu->id, CarbonImmutable::parse('2026-12-23 01:00'), CarbonImmutable::parse('2026-12-23 09:00'), 'Tự sửa');
    }

    private function assertTuChoi(string $chua, callable $viec): void
    {
        try {
            $viec();
            $this->fail("Phải từ chối: {$chua}.");
        } catch (ValidationException $loi) {
            $this->assertStringContainsString($chua, $loi->getMessage());
        }
    }

    private function nguoi(string $email, ?string $ma = null): User
    {
        return User::query()->where('email', $email)->firstOrFail()
            ->workAt($ma ? OrgUnit::query()->where('code', $ma)->firstOrFail() : OrgUnit::query()->whereNull('parent_id')->firstOrFail());
    }

    private function donVi(string $ma): int
    {
        return (int) OrgUnit::query()->where('code', $ma)->value('id');
    }

    private function luot(int $nguoi, string $vao, ?string $ra): Luot
    {
        return Luot::query()->create(['nhan_vien_id' => $nguoi, 'don_vi_id' => $this->donVi('A01'), 'vao_luc' => $vao, 'ra_luc' => $ra]);
    }
}
