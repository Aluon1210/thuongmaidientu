<?php

namespace Tests\Feature;

use App\Modules\Nen\Actions\ChanIp;
use App\Modules\Nen\Filament\Pages\GiamSatTruyCap;
use App\Modules\Nen\Models\LenhChanIp;
use App\Modules\Nen\Models\LuotTruyCap;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Giam sat truy cap (VH-11): ghi luot truy cap, chan IP, quyen xem.
 */
class GiamSatTruyCapTest extends TestCase
{
    use RefreshDatabase;

    private const IP = '203.0.113.9';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        config(['giam-sat.bat_chan' => true]);
        Route::get('/thu-giam-sat/{ma}', fn (string $ma) => $ma === 'hong' ? throw new \RuntimeException('hong') : 'ok')->middleware('web');
    }

    public function test_ghi_moi_yeu_cau_mot_lan_va_khong_luu_du_lieu_rieng(): void
    {
        $this->tu(self::IP)->get('/thu-giam-sat/SP-01?mat_khau=bi-mat')->assertOk();
        $this->tu('::ffff:'.self::IP)->get('/thu-giam-sat/hong')->assertStatus(500);
        $this->tu(self::IP)->get('/khong-co-trang-nay/bi-mat')->assertNotFound();
        $this->tu(self::IP)->get('/up')->assertOk();

        $this->assertSame(
            [['/thu-giam-sat/{ma}', 200], ['/thu-giam-sat/{ma}', 500], ['(chưa khớp)', 404]],
            LuotTruyCap::query()->orderBy('id')->get()->map(fn (LuotTruyCap $l): array => [$l->mau_duong_dan, $l->ma_phan_hoi])->all(),
        );
        $this->assertSame([self::IP], LuotTruyCap::query()->distinct()->pluck('dia_chi_ip')->all());
        $this->assertStringNotContainsString('bi-mat', LuotTruyCap::query()->get()->toJson());
    }

    public function test_loi_ghi_hoac_loi_kho_lenh_khong_lam_hong_phan_hoi(): void
    {
        // Khong xoa bang: tren MariaDB lenh DDL lam hong giao dich cua kiem thu.
        DB::listen(fn (QueryExecuted $cau) => preg_match('/luot_truy_cap|lenh_chan_ip/', $cau->sql) === 1 ? throw new \RuntimeException('kho loi') : null);

        $this->tu(self::IP)->get('/thu-giam-sat/a')->assertOk();
    }

    public function test_chan_dung_mot_dia_chi_roi_go_va_het_han(): void
    {
        $chu = $this->chu();
        $lenh = $this->chan($chu, self::IP);

        $this->tu(self::IP)->get('/thu-giam-sat/a')->assertForbidden()->assertHeader('X-Frame-Options')->assertDontSee('thử chặn');
        $this->tu(self::IP)->getJson('/thu-giam-sat/a')->assertForbidden();
        $this->tu('203.0.113.10')->get('/thu-giam-sat/a')->assertOk();
        $this->assertSame(2, LuotTruyCap::query()->where('bi_chan', true)->where('mau_duong_dan', '(bị chặn)')->count());
        $this->assertTuChoi('ip', fn () => $this->chan($chu, self::IP));

        $this->assertTrue(app(ChanIp::class)->go($chu, $lenh->id));
        $this->assertFalse(app(ChanIp::class)->go($chu, $lenh->id));
        $this->assertSame($chu->id, $lenh->refresh()->nguoi_go_id);
        $this->tu(self::IP)->get('/thu-giam-sat/a')->assertOk();

        // Het han thi tu mo, va chan lai duoc du chua don.
        $this->chan($chu, self::IP, 15);
        $this->travel(16)->minutes();
        $this->tu(self::IP)->get('/thu-giam-sat/a')->assertOk();
        $this->chan($chu, self::IP);
        $this->assertSame(3, LenhChanIp::query()->count());
        $this->assertSame(1, LenhChanIp::query()->whereNotNull('ip_dang_chan')->count());
    }

    public function test_tat_chan_thi_khong_tu_choi_va_khong_tao_lenh_moi(): void
    {
        $chu = $this->chu();
        $this->chan($chu, self::IP);
        config(['giam-sat.bat_chan' => false]);

        $this->tu(self::IP)->get('/thu-giam-sat/a')->assertOk();
        $this->assertTuChoi('ip', fn () => $this->chan($chu, '203.0.113.11'));
    }

    public function test_dau_vao_sai_va_dia_chi_duoc_bao_ve_bi_tu_choi(): void
    {
        $chu = $this->chu();
        config(['giam-sat.ip_bao_ve' => ['198.51.100.0/24']]);

        foreach (['abc', '203.0.113.0/24', '127.0.0.1', '::1', '198.51.100.7', '10.0.0.1'] as $ip) {
            $this->assertTuChoi('ip', fn () => $this->chan($chu, $ip, 60, '10.0.0.1'));
        }
        $this->assertTuChoi('ly_do', fn () => app(ChanIp::class)->chan($chu, self::IP, '  ', 60, '10.0.0.1'));
        $this->assertTuChoi('phut', fn () => $this->chan($chu, self::IP, 99999));
        $this->assertSame('2001:db8::1', $this->chan($chu, '2001:DB8:0:0::1')->dia_chi_ip);
        $this->assertSame(1, LenhChanIp::query()->count());
    }

    public function test_chi_chu_duoc_xem_va_thao_tac(): void
    {
        $this->get('/admin/giam-sat-truy-cap')->assertRedirect(route('login'));

        foreach (['ketoan@example.com' => null, 'ql.chuoia@example.com' => 'A', 'thungan.a01@example.com' => 'A01'] as $email => $ma) {
            $nguoi = $this->nguoi($email, $ma);
            $this->flushSession();
            $this->actingAs($nguoi)->get('/admin/giam-sat-truy-cap')->assertForbidden();
            Livewire::actingAs($nguoi)->test(GiamSatTruyCap::class)->assertForbidden();
            $this->assertThrows(fn () => $this->chan($nguoi, self::IP), AuthorizationException::class);
            $this->assertThrows(fn () => app(ChanIp::class)->go($nguoi, 1), AuthorizationException::class);
        }
        $this->assertSame(0, LenhChanIp::query()->count());

        $this->flushSession();
        $this->actingAs($this->chu())->get('/admin/giam-sat-truy-cap')->assertOk()->assertSee('Giám sát truy cập');
    }

    public function test_trang_loc_xem_ip_chan_va_go(): void
    {
        $this->tu(self::IP)->get('/thu-giam-sat/hong');
        $this->tu('203.0.113.10')->get('/thu-giam-sat/a');

        $trang = Livewire::actingAs($this->chu())->test(GiamSatTruyCap::class)
            ->assertSee('/thu-giam-sat/{ma}')
            ->set('nhom', '5xx')
            ->call('chonDuongDan', 'GET', '/thu-giam-sat/{ma}')->assertSee(self::IP)->assertDontSee('203.0.113.10')
            ->callAction('chanIp', ['ip' => self::IP, 'ly_do' => 'thử chặn', 'phut' => 60])->assertHasNoActionErrors();

        $this->assertSame(1, $trang->instance()->the()['tong']);
        $this->assertSame(1, array_sum(array_column($trang->instance()->bieuDo(), 'luot')));
        $trang->callAction('chanIp', ['ip' => self::IP, 'ly_do' => 'lần hai', 'phut' => 60])->assertHasActionErrors(['ip']);

        $lenh = LenhChanIp::query()->sole();
        // Mo lai trang: hop thoai chan vua bao loi con dang mo.
        $trang = Livewire::test(GiamSatTruyCap::class)->set('tab', 'lich_su')->assertSee('thử chặn')->assertSee('Đang chặn đến')
            ->callAction('goChan', arguments: ['id' => $lenh->id])->assertSee('Đã gỡ');
        $this->assertNotNull($lenh->refresh()->go_luc);

        $trang->set('tab', 'luot')->assertSee('500')->set('khoang', '7d')->assertOk()->set('khoang', 'xyz')->assertSet('khoang', '24h')
            ->set('ip', '192.0.2.1')->assertSee('Chưa có dữ liệu');
    }

    public function test_phan_trang_va_bao_loi_tai_so_lieu(): void
    {
        for ($i = 0; $i < 21; $i++) {
            $this->tu($i === 0 ? '192.0.2.200' : self::IP)->get('/thu-giam-sat/a');
            $this->travel(1)->seconds();
        }
        $trang = Livewire::actingAs($this->chu())->test(GiamSatTruyCap::class)->set('tab', 'luot')
            ->assertDontSee('192.0.2.200')->call('gotoPage', 2)->assertSee('192.0.2.200');

        DB::listen(fn (QueryExecuted $cau) => str_contains($cau->sql, 'luot_truy_cap') ? throw new \RuntimeException('kho loi') : null);
        $trang->call('lamMoi')->assertSee('Không tải được số liệu')->assertSee('Thử lại');
    }

    public function test_don_du_lieu_cu(): void
    {
        $chu = $this->chu();
        $this->tu(self::IP)->get('/thu-giam-sat/a');
        $this->chan($chu, self::IP);
        $this->travel(8)->days();
        $this->tu(self::IP)->get('/thu-giam-sat/b');

        $don = fn () => $this->artisan('model:prune', ['--model' => [LuotTruyCap::class, LenhChanIp::class]])->assertSuccessful()->run();
        $don();
        $this->assertSame([1, 1], [LuotTruyCap::query()->count(), LenhChanIp::query()->count()]);

        $this->travel(91)->days();
        $don();
        $this->assertSame([0, 0], [LuotTruyCap::query()->count(), LenhChanIp::query()->count()]);
    }

    private function tu(string $ip): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    private function chu(): User
    {
        return $this->nguoi('chu@example.com');
    }

    private function nguoi(string $email, ?string $ma = null): User
    {
        return User::query()->where('email', $email)->firstOrFail()
            ->workAt($ma ? OrgUnit::query()->where('code', $ma)->firstOrFail() : OrgUnit::query()->whereNull('parent_id')->firstOrFail());
    }

    private function chan(User $nguoi, string $ip, int $phut = 60, string $ipHienTai = '10.0.0.1'): LenhChanIp
    {
        return app(ChanIp::class)->chan($nguoi, $ip, 'thử chặn', $phut, $ipHienTai);
    }

    private function assertTuChoi(string $truong, callable $viec): void
    {
        try {
            $viec();
            $this->fail('Đáng lẽ phải bị từ chối.');
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($truong, $loi->errors());
        }
    }
}
