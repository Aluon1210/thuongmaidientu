<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Filament\Widgets\ChuaKiemKe;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Support\NhacKiemKe;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Nhac kiem ke. Du lieu mau: cua hang A01, A02, A11 (chuoi A), B01, B02 (chuoi B). "Hom nay" la 24/12/2026.
 */
class NhacKiemKeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->travelTo('2026-12-24 05:00:00');
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->sole();
    }

    private function phieu(string $ma, string $trangThai, string $luc = '2026-12-20 03:00:00', string $loai = 'kiem_ke'): void
    {
        DB::table('phieu_kiem_ke')->insert([
            'don_vi_id' => $this->unit($ma)->id, 'loai' => $loai, 'trang_thai' => $trangThai,
            'nguoi_tao_id' => User::query()->value('id'), 'created_at' => $luc,
        ]);
    }

    /** @return list<string> ma cua hang chua lam */
    private function chua(int $lui = 0): array
    {
        return NhacKiemKe::chuaKiemKe(OrgUnit::query(), $lui)->orderBy('code')->pluck('code')->all();
    }

    private function lamViec(string $email, string $ma): void
    {
        $this->actingAs(User::query()->where('email', $email)->sole()->workAt($this->unit($ma)));
    }

    public function test_ky_nua_thang_theo_gio_viet_nam(): void
    {
        $ky = fn (int $lui = 0): array => array_map(fn ($n) => $n->format('d/m'), NhacKiemKe::ky($lui));

        $this->assertSame(['16/12', '01/01'], $ky());
        $this->assertSame(['01/12', '16/12'], $ky(1));
        // 16:59 UTC ngay 15 van la ngay 15 o Viet Nam, 17:00 UTC da sang ngay 16.
        $this->travelTo('2026-12-15 16:59:00');
        $this->assertSame(['01/12', '16/12'], $ky());
        $this->assertSame(['16/11', '01/12'], $ky(1));
        $this->travelTo('2026-12-15 17:00:00');
        $this->assertSame(['16/12', '01/01'], $ky());
    }

    public function test_chi_phieu_da_gui_trong_ky_moi_tinh_la_da_lam(): void
    {
        $this->phieu('A01', 'hoan_thanh');
        $this->phieu('A02', 'cho_duyet');
        $this->phieu('A11', 'ban_nhap');
        $this->phieu('A11', 'da_huy');
        $this->phieu('B01', 'hoan_thanh', loai: 'ton_dau_ky');
        // 15/12 23:00 gio Viet Nam: ky truoc.
        $this->phieu('B02', 'hoan_thanh', '2026-12-15 16:00:00');

        // L01 la cua hang o Lao trong du lieu mau.
        $this->assertSame(['A11', 'B01', 'B02', 'L01'], $this->chua());
        $this->assertNotContains('B02', $this->chua(1));
    }

    public function test_chi_nhac_nguoi_lap_phieu_o_cua_hang_chua_lam(): void
    {
        $this->phieu('A02', 'hoan_thanh');
        $this->artisan('kiem-ke:nhac')->assertSuccessful();

        $nhan = User::query()->whereIn('id', DB::table('notifications')->pluck('notifiable_id'))->pluck('email')->all();
        $this->assertContains('thukho.a01@example.com', $nhan);
        $this->assertContains('ql.a01@example.com', $nhan);
        foreach (['thungan.a01@example.com', 'ketoan@example.com', 'chu@example.com'] as $khong) {
            $this->assertNotContains($khong, $nhan);
        }

        DB::table('notifications')->delete();
        $this->phieu('A01', 'cho_duyet');
        $this->artisan('kiem-ke:nhac')->assertSuccessful();
        $this->assertStringNotContainsString($this->unit('A01')->name, (string) json_encode(DB::table('notifications')->pluck('data'), JSON_UNESCAPED_UNICODE));
    }

    public function test_lich_nhac_ngay_15_va_cuoi_thang(): void
    {
        $this->artisan('list')->assertSuccessful();

        $lich = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains((string) $e->command, 'kiem-ke:nhac'));

        // lastDayOfMonth tinh ngay cuoi theo thang luc nap lich (schedule:run nap lai moi phut).
        $this->assertSame('0 8 15 * *', $lich->first()->expression);
        $this->assertMatchesRegularExpression('/^0 8 (28|29|30|31) \* \*$/', $lich->last()->expression);
        $this->assertSame([NhacKiemKe::GIO, NhacKiemKe::GIO], $lich->map->timezone->values()->all());
    }

    public function test_cap_tren_thay_cua_hang_chua_lam_trong_pham_vi(): void
    {
        $this->phieu('A02', 'hoan_thanh');
        $this->phieu('A01', 'hoan_thanh', '2026-12-10 03:00:00');

        $this->lamViec('chu@example.com', 'DN');
        Livewire::test(ChuaKiemKe::class)
            ->assertCanSeeTableRecords([$this->unit('A01'), $this->unit('B01')])
            ->assertCanNotSeeTableRecords([$this->unit('A02')])
            ->assertSee(['Kỳ 16/12 – 31/12', 'Đã làm', 'Chưa làm']);

        $this->lamViec('ql.a01@example.com', 'A01');
        Livewire::test(ChuaKiemKe::class)->assertCountTableRecords(1)->assertCanSeeTableRecords([$this->unit('A01')]);

        $this->lamViec('thungan.a01@example.com', 'A01');
        Livewire::test(ChuaKiemKe::class)->assertForbidden();

        $this->assertNotContains(ChuaKiemKe::class, array_keys(FilamentShield::getWidgets() ?? []));
    }
}
