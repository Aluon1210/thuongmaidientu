<?php

namespace Tests\Feature;

use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Filament\Resources\NhaCungCap\Pages\ManageNhaCungCap;
use App\Models\NhaCungCap;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Nha cung cap dung chung toan doanh nghiep: xem theo quyen, them sua xoa chi o don vi goc.
 */
class NhaCungCapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_owner_creates_edits_and_deactivates(): void
    {
        $this->actAs('chu@example.com', 'DN');

        Livewire::test(ManageNhaCungCap::class)
            ->callAction('create', ['ten' => 'Công ty May A', 'so_dien_thoai' => '0901234567'])
            ->assertHasNoActionErrors();
        $ncc = NhaCungCap::query()->sole();
        $this->assertTrue($ncc->dang_hoat_dong);

        Livewire::test(ManageNhaCungCap::class)
            ->callAction(TestAction::make('edit')->table($ncc), ['ten' => 'Công ty May B', 'dang_hoat_dong' => false])
            ->assertHasNoActionErrors();

        $this->assertSame('Công ty May B', $ncc->refresh()->ten);
        $this->assertFalse($ncc->dang_hoat_dong);
    }

    public function test_name_is_required(): void
    {
        $this->actAs('chu@example.com', 'DN');

        Livewire::test(ManageNhaCungCap::class)
            ->callAction('create', ['ten' => ''])
            ->assertHasActionErrors(['ten' => 'required']);
    }

    public function test_search_by_name_and_phone_and_filter_by_status(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $may = NhaCungCap::query()->create(['ten' => 'May Nam', 'so_dien_thoai' => '0901111111']);
        $giay = NhaCungCap::query()->create(['ten' => 'Giày Bắc', 'so_dien_thoai' => '0902222222', 'dang_hoat_dong' => false]);

        Livewire::test(ManageNhaCungCap::class)
            ->searchTable('May Nam')->assertCanSeeTableRecords([$may])->assertCanNotSeeTableRecords([$giay])
            ->searchTable('2222')->assertCanSeeTableRecords([$giay])->assertCanNotSeeTableRecords([$may])
            ->searchTable('')
            ->filterTable('dang_hoat_dong', true)->assertCanSeeTableRecords([$may])->assertCanNotSeeTableRecords([$giay]);
    }

    public function test_cannot_delete_supplier_with_documents(): void
    {
        $owner = $this->actAs('chu@example.com', 'DN');
        $donVi = $this->unit('A01')->id;
        $coPhieuNhap = NhaCungCap::query()->create(['ten' => 'Có phiếu nhập']);
        $coPhieuChi = NhaCungCap::query()->create(['ten' => 'Có phiếu chi']);
        $trong = NhaCungCap::query()->create(['ten' => 'Chưa có gì']);
        DB::table('phieu_nhap_hang')->insert(['don_vi_id' => $donVi, 'nha_cung_cap_id' => $coPhieuNhap->id, 'nguoi_tao_id' => $owner->id]);
        DB::table('phieu_chi_nha_cung_cap')->insert([
            'don_vi_id' => $donVi, 'nha_cung_cap_id' => $coPhieuChi->id, 'nguoi_tao_id' => $owner->id,
            'so_tien' => 1000, 'hinh_thuc' => 'chuyen_khoan', 'chi_luc' => now(),
        ]);

        foreach ([$coPhieuNhap, $coPhieuChi, $trong] as $ncc) {
            Livewire::test(ManageNhaCungCap::class)->callAction(TestAction::make('delete')->table($ncc));
        }

        $this->assertModelExists($coPhieuNhap);
        $this->assertModelExists($coPhieuChi);
        $this->assertModelMissing($trong);
    }

    public function test_user_without_permission_cannot_open_the_page(): void
    {
        $this->actingAs($this->staff('thungan.a01@example.com'))
            ->get(NhaCungCapResource::getUrl('index'))
            ->assertForbidden();
    }

    public function test_view_permission_only_allows_viewing(): void
    {
        Role::findByName('Kế toán', 'web')->revokePermissionTo(['Create:NhaCungCap', 'Update:NhaCungCap']);
        $ncc = NhaCungCap::query()->create(['ten' => 'May Nam']);
        $this->actAs('ketoan@example.com', 'DN');

        Livewire::test(ManageNhaCungCap::class)
            ->assertCanSeeTableRecords([$ncc])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($ncc))
            ->assertActionHidden(TestAction::make('delete')->table($ncc))
            ->assertActionVisible(TestAction::make('view')->table($ncc));
    }

    public function test_write_permission_only_works_at_company_level(): void
    {
        $this->grant('Thu ngân', ['ViewAny', 'View', 'Create', 'Update', 'Delete']);
        $this->grant('Kế toán', ['ViewAny', 'View', 'Create', 'Update', 'Delete']);
        $ncc = NhaCungCap::query()->create(['ten' => 'May Nam']);

        $this->actAs('thungan.a01@example.com', 'A01');
        Livewire::test(ManageNhaCungCap::class)
            ->assertCanSeeTableRecords([$ncc])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($ncc))
            ->assertActionHidden(TestAction::make('delete')->table($ncc));

        $this->actAs('ketoan@example.com', 'DN');
        Livewire::test(ManageNhaCungCap::class)
            ->assertActionVisible('create')
            ->assertActionVisible(TestAction::make('edit')->table($ncc));
    }

    /**
     * @param  list<string>  $thaoTac
     */
    private function grant(string $vaiTro, array $thaoTac): void
    {
        $role = Role::findByName($vaiTro, 'web');

        foreach ($thaoTac as $ten) {
            $role->givePermissionTo(Permission::findOrCreate($ten.':NhaCungCap', 'web'));
        }
    }

    private function actAs(string $email, string $unitCode): User
    {
        $user = $this->staff($email)->workAt($this->unit($unitCode));
        $this->actingAs($user);

        return $user;
    }

    private function staff(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function unit(string $code): OrgUnit
    {
        return OrgUnit::query()->where('code', $code)->firstOrFail();
    }
}
