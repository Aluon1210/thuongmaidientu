<?php

namespace Tests\Feature;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Filament\Resources\OrgUnits\OrgUnitResource;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\CreateOrgUnit;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\EditOrgUnit;
use App\Modules\Nen\Filament\Resources\OrgUnits\Pages\ListOrgUnits;
use App\Modules\Nen\Filament\Resources\Users\Pages\ListUsers;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/**
 * Don vi quoc gia va pham vi theo nuoc (OpenSpec da-quoc-gia, nhom 1).
 */
class QuocGiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_moi_don_vi_thuoc_dung_mot_nuoc_va_doc_duoc_thong_so(): void
    {
        $this->assertNull($this->unit('DN')->quoc_gia_id);
        $this->assertNull($this->unit('DN')->quocGia());

        foreach (OrgUnit::query()->whereNot('type', OrgUnitType::Company->value)->get() as $unit) {
            $nuoc = str_starts_with($unit->code, 'L') ? 'LA' : 'VN';
            $this->assertSame($this->unit($nuoc)->id, $unit->quoc_gia_id, $unit->code);
        }

        $this->assertSame('VND', $this->unit('A01')->quocGia()['tien_te']);
        $this->assertSame('LAK', $this->unit('L01')->quocGia()['tien_te']);
        $this->assertSame('856', $this->unit('LA')->quocGia()['dau_so']);
        $this->assertTrue($this->unit('A01')->batMoDun('sepay'));
        $this->assertFalse($this->unit('L01')->batMoDun('sepay'));
        $this->assertFalse($this->unit('DN')->batMoDun('sepay'));
    }

    public function test_khong_chuyen_don_vi_sang_nuoc_khac_va_khong_doi_ma_nuoc(): void
    {
        $this->actAs('chu@example.com');

        foreach (['A01' => 'L', 'A' => 'LA', 'A-KHO' => 'LA', 'L01' => 'A'] as $ma => $cha) {
            $this->assertBiChan(fn () => $this->unit($ma)->update(['parent_id' => $this->unit($cha)->id]));
        }

        $this->assertBiChan(fn () => $this->unit('LA')->update(['ma_quoc_gia' => 'VN']));
        $this->assertBiChan(fn () => $this->unit('A01')->update(['ma_quoc_gia' => 'LA']));
        $this->assertBiChan(fn () => $this->unit('A01')->forceFill(['quoc_gia_id' => $this->unit('LA')->id])->save());
        $this->assertBiChan(fn () => $this->unit('L01')->update(['province_id' => $this->unit('T-HN')->id]));

        $this->unit('A01')->update(['parent_id' => $this->unit('B')->id]);
        $this->assertSame($this->unit('B')->id, $this->unit('A01')->parent_id);
    }

    public function test_chu_tao_nuoc_va_tao_chuoi_o_lao(): void
    {
        OrgUnit::query()->whereIn('code', ['L01', 'L-KHO'])->get()->each->delete();
        $this->unit('L')->delete();
        $this->unit('LA')->assignments()->delete();
        $this->unit('LA')->delete();
        $this->actAs('chu@example.com');

        Livewire::test(CreateOrgUnit::class)
            ->fillForm(['type' => OrgUnitType::Country->value])
            ->assertFormSet(['parent_id' => $this->unit('DN')->id])
            ->fillForm(['ma_quoc_gia' => 'LA', 'name' => 'Lào', 'code' => 'LA'])
            ->call('create')
            ->assertHasNoFormErrors();

        $lao = $this->unit('LA');
        $this->assertSame($lao->id, $lao->quoc_gia_id);
        $this->assertSame($this->unit('DN')->id, $lao->parent_id);

        Livewire::test(CreateOrgUnit::class)
            ->fillForm(['type' => OrgUnitType::Chain->value, 'parent_id' => $lao->id, 'name' => 'Chuỗi mới', 'code' => 'L2'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame($lao->id, $this->unit('L2')->quoc_gia_id);
    }

    public function test_bieu_mau_tu_choi_ma_trung_va_cha_la_doanh_nghiep(): void
    {
        $this->actAs('chu@example.com');

        Livewire::test(CreateOrgUnit::class)
            ->fillForm(['type' => OrgUnitType::Country->value])
            ->fillForm(['ma_quoc_gia' => 'LA', 'name' => 'Lào 2', 'code' => 'LA2'])
            ->call('create')
            ->assertHasFormErrors(['ma_quoc_gia' => 'unique']);

        Livewire::test(CreateOrgUnit::class)
            ->fillForm(['type' => OrgUnitType::Chain->value])
            ->assertFormSet(['parent_id' => null])
            ->fillForm(['parent_id' => $this->unit('DN')->id, 'name' => 'Chuỗi lạc', 'code' => 'X'])
            ->call('create')
            ->assertHasFormErrors(['parent_id']);

        $this->assertFalse(OrgUnit::query()->whereIn('code', ['LA2', 'X'])->exists());
    }

    public function test_o_thuoc_don_vi_nhom_theo_nuoc_va_o_tinh_cung_nuoc(): void
    {
        $this->actAs('chu@example.com');

        Livewire::test(CreateOrgUnit::class)
            ->fillForm(['type' => OrgUnitType::Store->value])
            ->assertFormFieldExists('parent_id', function (Select $o): bool {
                $nhom = $o->getOptions();

                return array_keys($nhom) === ['Việt Nam', 'Lào'] && array_key_exists($this->unit('L')->id, $nhom['Lào']);
            })
            ->fillForm(['parent_id' => $this->unit('L')->id])
            ->assertFormFieldExists('province_id', fn (Select $o): bool => $o->getOptions() === [])
            ->fillForm(['province_id' => $this->unit('T-HN')->id, 'name' => 'L02', 'code' => 'L02'])
            ->call('create')
            ->assertHasFormErrors(['province_id']);

        Livewire::test(EditOrgUnit::class, ['record' => $this->unit('A01')->id])
            ->assertFormFieldExists('parent_id', fn (Select $o): bool => array_keys($o->getOptions()) === ['Việt Nam'])
            ->fillForm(['parent_id' => $this->unit('L')->id])
            ->call('save')
            ->assertHasFormErrors(['parent_id']);

        $this->assertSame($this->unit('VN')->id, $this->unit('A01')->quoc_gia_id);
    }

    public function test_chi_chu_tao_sua_xoa_don_vi_nuoc(): void
    {
        foreach (['ql.chuoia@example.com', 'gd.lao@example.com'] as $email) {
            $nguoi = $this->actAs($email);

            $this->assertFalse($nguoi->can('update', $this->unit('LA')), $email);
            $this->assertFalse($nguoi->can('delete', $this->unit('LA')), $email);

            Livewire::test(CreateOrgUnit::class)
                ->fillForm(['type' => OrgUnitType::Country->value, 'ma_quoc_gia' => 'LA', 'name' => 'Lậu', 'code' => 'LAU'])
                ->call('create')
                ->assertHasFormErrors(['type']);
        }

        $this->assertFalse(OrgUnit::query()->where('code', 'LAU')->exists());
        $this->actingAs($this->staff('gd.lao@example.com'))
            ->get(OrgUnitResource::getUrl('edit', ['record' => $this->unit('LA')]))
            ->assertForbidden();
    }

    public function test_nuoc_con_don_vi_thi_khong_xoa_duoc_nuoc_trong_thi_xoa_duoc(): void
    {
        $chu = $this->actAs('chu@example.com');

        $this->assertFalse($this->unit('LA')->canBeDeleted());
        $this->assertFalse($this->unit('VN')->canBeDeleted());
        $this->assertBiChan(fn () => $this->unit('LA')->delete());

        OrgUnit::query()->whereIn('code', ['L01', 'L-KHO'])->get()->each->delete();
        $this->unit('L')->delete();
        $this->unit('LA')->assignments()->delete();

        $this->assertTrue($chu->can('delete', $this->unit('LA')));
        $this->unit('LA')->delete();
        $this->assertFalse(OrgUnit::query()->where('code', 'LA')->exists());
    }

    public function test_giam_doc_nuoc_lao_chi_thay_lao(): void
    {
        $this->actAs('gd.lao@example.com');

        Livewire::test(ListOrgUnits::class)
            ->assertCanSeeTableRecords($this->units('LA', 'L', 'L01', 'L-KHO'))
            ->assertCanNotSeeTableRecords($this->units('DN', 'VN', 'A', 'A01', 'T-HN'));

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$this->staff('gd.lao@example.com')])
            ->assertCanNotSeeTableRecords([$this->staff('ql.chuoia@example.com'), $this->staff('thungan.a01@example.com'), $this->staff('chu@example.com')]);

        $this->get(OrgUnitResource::getUrl('edit', ['record' => $this->unit('A01')]))->assertNotFound();
        $this->assertFalse($this->staff('gd.lao@example.com')->canAccessUnit($this->unit('A01')));
    }

    public function test_quan_ly_chuoi_viet_nam_khong_thay_lao(): void
    {
        $this->actAs('ql.chuoia@example.com');

        Livewire::test(ListUsers::class)->assertCanNotSeeTableRecords([$this->staff('gd.lao@example.com')]);
        Livewire::test(ListOrgUnits::class)->assertCanNotSeeTableRecords($this->units('LA', 'L', 'L01'));
        $this->get(OrgUnitResource::getUrl('edit', ['record' => $this->unit('L01')]))->assertNotFound();
    }

    private function assertBiChan(callable $viec): void
    {
        try {
            $viec();
        } catch (LogicException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Phải bị chặn.');
    }

    private function actAs(string $email): User
    {
        $user = $this->staff($email);
        $this->actingAs($user);
        $user->workAt($user->assignments()->firstOrFail()->orgUnit);

        return Auth::user();
    }

    private function staff(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function unit(string $code): OrgUnit
    {
        return OrgUnit::query()->where('code', $code)->firstOrFail();
    }

    /** @return array<int, OrgUnit> */
    private function units(string ...$codes): array
    {
        return array_map($this->unit(...), $codes);
    }
}
