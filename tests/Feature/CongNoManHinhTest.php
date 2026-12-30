<?php

namespace Tests\Feature;

use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Filament\Resources\NhaCungCap\Pages\CongNoNhaCungCap;
use App\Filament\Resources\NhaCungCap\Pages\ManageNhaCungCap;
use App\Filament\Resources\NhaCungCap\RelationManagers\PhieuChiRelationManager;
use App\Filament\Resources\NhaCungCap\RelationManagers\PhieuNhapRelationManager;
use App\Models\NhaCungCap;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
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
 * Man hinh cong no: so no, ghi phieu chi, chu xoa phieu ghi nham, chi nguoi cap cong ty thay.
 */
class CongNoManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private NhaCungCap $ncc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->ncc = NhaCungCap::create(['ten' => 'Nhà cung cấp']);

        // Hai phieu hoan thanh 30 va 20 trieu, mot ban nhap khong tinh.
        $nguoi = $this->nhanVien('chu@example.com')->id;
        foreach ([['hoan_thanh', 30_000_000], ['hoan_thanh', 20_000_000], ['ban_nhap', 7_000_000]] as [$trangThai, $tien]) {
            DB::table('phieu_nhap_hang')->insert([
                'don_vi_id' => $this->donVi('A01'), 'nha_cung_cap_id' => $this->ncc->id, 'trang_thai' => $trangThai,
                'tong_tien' => $tien, 'tien_thue' => 0, 'nguoi_tao_id' => $nguoi, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function test_paying_part_leaves_the_rest_owed(): void
    {
        $this->chu();
        Livewire::test(ManageNhaCungCap::class)->assertTableColumnStateSet('con_no', 50_000_000, $this->ncc)
            ->sortTable('con_no', 'desc')->assertCanSeeTableRecords([$this->ncc]);

        $this->trang()->assertSee('không lấy tiền từ két')->mountAction('ghiPhieuChi')->assertMountedActionModalSee('Không lấy tiền từ két');
        $this->trang()
            ->callAction('ghiPhieuChi', ['so_tien' => 35_000_000, 'hinh_thuc' => 'chuyen_khoan', 'ngay_chi' => '2026-01-05'])
            ->assertHasNoActionErrors()
            ->assertNotified('Đã ghi phiếu chi.')
            ->assertRedirect($this->diaChi());

        // Ngay chi la ngay Viet Nam, luu UTC.
        $this->assertSame('2026-01-04 17:00:00', DB::table('phieu_chi_nha_cung_cap')->value('chi_luc'));
        $this->trang()->assertSee('50.000.000 ₫')->assertSee('35.000.000 ₫')->assertSee('15.000.000 ₫');
        $this->bang(PhieuNhapRelationManager::class)->assertCountTableRecords(2);
        $this->bang(PhieuChiRelationManager::class)->assertCountTableRecords(1);
    }

    public function test_server_refusals_are_shown_and_nothing_is_written(): void
    {
        $this->chu();

        $this->trang()
            ->callAction('ghiPhieuChi', ['so_tien' => 50_000_001, 'hinh_thuc' => 'tien_mat', 'ngay_chi' => '2026-01-05'])
            ->assertNotified('Chi quá số còn nợ (50.000.000 ₫).')
            ->assertActionMounted('ghiPhieuChi');
        $this->trang()
            ->callAction('ghiPhieuChi', ['so_tien' => 1000, 'hinh_thuc' => 'tien_mat', 'ngay_chi' => now()->addDays(2)->toDateString()])
            ->assertHasActionErrors(['ngay_chi']);

        $this->assertSame(0, PhieuChiNhaCungCap::query()->count());
    }

    public function test_only_the_owner_deletes_a_wrong_payment(): void
    {
        $this->capQuyen('Kế toán');
        $this->chu();
        $this->trang()->callAction('ghiPhieuChi', ['so_tien' => 1000, 'hinh_thuc' => 'tien_mat', 'ngay_chi' => '2026-01-05']);
        $phieu = PhieuChiNhaCungCap::query()->sole();

        $this->actingAs($this->lamViec('ketoan@example.com', 'DN'));
        $this->trang()->assertActionVisible('ghiPhieuChi');
        $this->bang(PhieuChiRelationManager::class)->assertActionHidden(TestAction::make('delete')->table($phieu));

        $this->chu();
        $this->bang(PhieuChiRelationManager::class)->callAction(TestAction::make('delete')->table($phieu))->assertRedirect($this->diaChi());
        $this->assertSame(0, PhieuChiNhaCungCap::query()->count());
        $this->assertSame(50_000_000, NhaCungCap::query()->kemCongNo()->find($this->ncc->id)?->con_no);
    }

    public function test_a_store_user_sees_no_debt_even_with_the_permissions(): void
    {
        $this->capQuyen('Thủ kho');
        $this->actingAs($this->lamViec('thukho.a01@example.com', 'A01'));

        Livewire::test(ManageNhaCungCap::class)
            ->assertCanSeeTableRecords([$this->ncc])
            ->assertTableColumnHidden('con_no')
            ->assertActionHidden(TestAction::make('congNo')->table($this->ncc));
        $this->get($this->diaChi())->assertForbidden();
        $this->assertFalse(PhieuNhapRelationManager::canViewForRecord($this->ncc, CongNoNhaCungCap::class));
        $this->assertFalse(PhieuChiRelationManager::canViewForRecord($this->ncc, CongNoNhaCungCap::class));
    }

    private function capQuyen(string $vaiTro): void
    {
        foreach (['ViewAny:NhaCungCap', 'View:NhaCungCap', 'ViewAny:PhieuChiNhaCungCap', 'View:PhieuChiNhaCungCap', 'Create:PhieuChiNhaCungCap'] as $quyen) {
            Role::findByName($vaiTro, 'web')->givePermissionTo(Permission::findOrCreate($quyen, 'web'));
        }
    }

    private function chu(): User
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->actingAs($chu);

        return $chu;
    }

    private function diaChi(): string
    {
        return NhaCungCapResource::getUrl('cong-no', ['record' => $this->ncc]);
    }

    private function trang(): Testable
    {
        return Livewire::test(CongNoNhaCungCap::class, ['record' => $this->ncc->id]);
    }

    /** @param  class-string  $lop */
    private function bang(string $lop): Testable
    {
        return Livewire::test($lop, ['ownerRecord' => $this->ncc, 'pageClass' => CongNoNhaCungCap::class]);
    }
}
