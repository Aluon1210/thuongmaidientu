<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\EditOrgUnit;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\ListOrgUnits;
use App\Modules\Nen\Filament\Resources\Users\Pages\ListUsers;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/**
 * Quan ly theo tinh va xep hang cua hang. Du lieu mau: tinh Ha Noi gom A01, A02 (chuoi A) va B02 (chuoi B).
 */
class QuanLyTinhTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_quan_ly_tinh_thay_cua_hang_cua_moi_chuoi_trong_tinh(): void
    {
        $this->actAs('ql.hanoi@example.com', 'T-HN');

        Livewire::test(ListOrgUnits::class)
            ->assertCanSeeTableRecords($this->units('T-HN', 'A01', 'A02', 'B02'))
            ->assertCanNotSeeTableRecords($this->units('A', 'B', 'A11', 'B01', 'T-DN'));

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords(User::query()->whereIn('email', ['ql.a01@example.com', 'thungan.a01@example.com'])->get())
            ->assertCanNotSeeTableRecords(User::query()->whereIn('email', ['ql.chuoia@example.com', 'ql.chuoib@example.com'])->get());

        $this->get('/admin/org-units/'.$this->unit('B01')->id.'/edit')->assertNotFound();
    }

    public function test_quan_ly_tinh_bo_nhiem_quan_ly_cua_hang_nhung_khong_tao_nguoi_ngang_cap(): void
    {
        $user = $this->actAs('ql.hanoi@example.com', 'T-HN');
        $quanLy = Role::findByName('Quản lý', 'web');

        $this->assertTrue($user->canAssign($this->unit('A01'), $quanLy));
        $this->assertTrue($user->canAssign($this->unit('B02'), $quanLy));
        $this->assertFalse($user->canAssign($this->unit('T-HN'), $quanLy));
        $this->assertFalse($user->canAssign($this->unit('B01'), $quanLy));
    }

    public function test_quan_ly_tinh_sua_thong_tin_nhung_khong_chuyen_tao_xoa_cua_hang(): void
    {
        $user = $this->actAs('ql.hanoi@example.com', 'T-HN');
        $store = $this->unit('B02');
        $chain = $store->parent_id;

        $this->assertTrue($user->can('update', $store));
        $this->assertFalse($user->can('create', OrgUnit::class));
        $this->assertFalse($user->can('delete', $store));

        // O "Tinh" bi khoa nen gia tri gui len khong duoc luu.
        Livewire::test(EditOrgUnit::class, ['record' => $store->id])
            ->fillForm(['phone' => '024 1111', 'province_id' => $this->unit('T-DN')->id])
            ->call('save')
            ->assertHasNoFormErrors();

        // Co gui don vi cha khac thi bi tu choi.
        Livewire::test(EditOrgUnit::class, ['record' => $store->id])
            ->fillForm(['parent_id' => $this->unit('A')->id])
            ->call('save')
            ->assertHasFormErrors(['parent_id']);

        $store->refresh();
        $this->assertSame(['024 1111', $chain, $this->unit('T-HN')->id], [$store->phone, $store->parent_id, $store->province_id]);
    }

    public function test_chi_chu_dat_duoc_tinh_va_tinh_con_cua_hang_khong_xoa_duoc(): void
    {
        $this->actAs('ql.chuoia@example.com', 'A');
        Livewire::test(EditOrgUnit::class, ['record' => $this->unit('A01')->id])
            ->fillForm(['province_id' => $this->unit('T-DN')->id])
            ->call('save');
        $this->assertSame($this->unit('T-HN')->id, $this->unit('A01')->province_id);

        $this->actAs('chu@example.com', 'DN');
        Livewire::test(EditOrgUnit::class, ['record' => $this->unit('A01')->id])
            ->fillForm(['province_id' => $this->unit('T-DN')->id])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($this->unit('T-DN')->id, $this->unit('A01')->province_id);
        $this->assertFalse($this->unit('T-DN')->canBeDeleted());

        $this->expectException(LogicException::class);
        $this->unit('A')->update(['province_id' => $this->unit('T-DN')->id]);
    }

    public function test_xep_hang_tinh_don_hoan_thanh_trong_ky_va_tru_hang_tra(): void
    {
        $this->travelTo('2026-12-23 05:00:00');
        $goc = $this->don('A01', 10_000_000, '2026-12-10 03:00:00');
        $this->don('A01', -2_000_000, '2026-12-11 03:00:00', don: $goc);
        $this->don('B02', 9_000_000, '2026-12-12 03:00:00');
        $this->don('B02', 50_000_000, null, trangThai: 'cho_xac_nhan');
        // 30/11 23:30 gio Viet Nam: thuoc thang truoc.
        $this->don('A02', 7_000_000, '2026-11-30 16:30:00');
        $this->don('B01', 99_000_000, '2026-12-12 03:00:00');
        $this->actAs('ql.hanoi@example.com', 'T-HN');

        $trang = Livewire::test(XepHangCuaHang::class)
            ->assertCanSeeTableRecords($this->units('B02', 'A01', 'A02'), inOrder: true)
            ->assertCanNotSeeTableRecords($this->units('B01', 'A11'))
            ->assertTableColumnStateSet('doanh_thu', 8_000_000, $this->unit('A01'))
            ->assertTableColumnStateSet('so_don', 1, $this->unit('A01'))
            ->assertTableColumnStateSet('doanh_thu', 9_000_000, $this->unit('B02'))
            ->assertTableColumnStateSet('doanh_thu', 0, $this->unit('A02'))
            ->assertTableColumnStateSet('chuoi', 'Chuỗi B', $this->unit('B02'));

        $trang->filterTable('ky', ['ky' => 'thang-truoc'])
            ->assertTableColumnStateSet('doanh_thu', 7_000_000, $this->unit('A02'))
            ->assertTableColumnStateSet('doanh_thu', 0, $this->unit('A01'));
    }

    public function test_thu_ngan_khong_mo_duoc_xep_hang(): void
    {
        $this->actAs('thungan.a01@example.com', 'A01');

        $this->assertFalse(XepHangCuaHang::canAccess());
        $this->get('/admin/xep-hang-cua-hang')->assertForbidden();
    }

    private function don(string $ma, int $tien, ?string $luc, ?int $don = null, string $trangThai = 'hoan_thanh'): int
    {
        return DB::table('don_hang')->insertGetId([
            'kenh' => 'tai_quay', 'trang_thai' => $trangThai, 'don_vi_id' => $this->unit($ma)->id,
            'don_goc_id' => $don, 'tien_hang' => $tien, 'tong_tien' => $tien, 'hoan_thanh_luc' => $luc,
        ]);
    }

    private function actAs(string $email, string $ma): User
    {
        $user = User::query()->where('email', $email)->firstOrFail()->workAt($this->unit($ma));
        $this->actingAs($user);

        return $user;
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }

    private function units(string ...$ma): array
    {
        return array_map(fn (string $m) => $this->unit($m), $ma);
    }
}
