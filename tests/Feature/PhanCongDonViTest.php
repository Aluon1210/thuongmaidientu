<?php

namespace Tests\Feature;

use App\Modules\Nen\Filament\Resources\Users\Pages\EditUser;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Don vi ngung hoat dong: khong gan moi duoc, phan cong cu giu nguyen.
 */
class PhanCongDonViTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->owner = $this->staff('chu@example.com')->workAt($this->unit('DN'));
        $this->cashier = $this->staff('thungan.a01@example.com');
        $this->actingAs($this->owner);
    }

    public function test_cannot_assign_to_inactive_unit(): void
    {
        $this->deactivate('A02');

        $this->assertRejected([$this->row('A01', 'Thu ngân'), $this->row('A02', 'Thu ngân')]);
    }

    public function test_cannot_change_role_at_inactive_unit(): void
    {
        $this->deactivate('A01');

        $this->assertRejected([$this->row('A01', 'Thủ kho')]);
    }

    public function test_old_assignment_is_kept_and_can_be_removed(): void
    {
        $this->deactivate('A01');

        $this->cashier->syncAssignments([$this->row('A01', 'Thu ngân'), $this->row('A02', 'Thu ngân')], $this->owner);
        $this->assertSame([$this->unit('A01')->id, $this->unit('A02')->id], $this->assignedUnits());

        $this->cashier->syncAssignments([$this->row('A02', 'Thu ngân')], $this->owner);
        $this->assertSame([$this->unit('A02')->id], $this->assignedUnits());
    }

    public function test_form_hides_inactive_units_except_current_one(): void
    {
        $this->deactivate('A01');
        $this->deactivate('A02');
        $undo = Repeater::fake();

        $this->editCashier()
            ->assertFormFieldExists('assignments.0.org_unit_id', function (Select $field): bool {
                $options = $field->getOptions();

                return str_contains($options[$this->unit('A01')->id] ?? '', 'đã ngừng hoạt động')
                    && ! array_key_exists($this->unit('A02')->id, $options);
            })
            ->assertFormFieldExists('assignments.0.role_id', fn (Select $field): bool => array_keys($field->getOptions()) === [$this->role('Thu ngân')->id])
            ->fillForm(['name' => 'Tên Mới'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Tên Mới', $this->cashier->refresh()->name);
        $this->assertSame([$this->unit('A01')->id], $this->assignedUnits());

        $undo();
    }

    public function test_form_rejects_inactive_unit(): void
    {
        $this->deactivate('A02');
        $undo = Repeater::fake();

        $this->editCashier()
            ->fillForm(['assignments' => [$this->row('A02', 'Thu ngân')]])
            ->call('save')
            ->assertHasFormErrors(['assignments.0.org_unit_id']);

        $this->assertSame([$this->unit('A01')->id], $this->assignedUnits());

        $undo();
    }

    /**
     * @param  list<array{org_unit_id: int, role_id: int}>  $rows
     */
    private function assertRejected(array $rows): void
    {
        $before = $this->cashier->assignments()->get()->toArray();

        try {
            $this->cashier->syncAssignments($rows, $this->owner);
            $this->fail('Phải từ chối gán vào đơn vị đã ngừng hoạt động.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('đã ngừng hoạt động', $e->errors()['assignments'][0]);
        }

        $this->assertSame($before, $this->cashier->assignments()->get()->toArray());
    }

    /**
     * @return Testable<EditUser>
     */
    private function editCashier(): Testable
    {
        return Livewire::test(EditUser::class, ['record' => $this->cashier->getKey()]);
    }

    private function deactivate(string $code): void
    {
        $this->unit($code)->update(['is_active' => false]);
    }

    /**
     * @return list<int>
     */
    private function assignedUnits(): array
    {
        return $this->cashier->assignments()->orderBy('org_unit_id')->pluck('org_unit_id')->all();
    }

    /**
     * @return array{org_unit_id: int, role_id: int}
     */
    private function row(string $code, string $role): array
    {
        return ['org_unit_id' => $this->unit($code)->id, 'role_id' => $this->role($role)->id];
    }

    private function staff(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function unit(string $code): OrgUnit
    {
        return OrgUnit::query()->where('code', $code)->firstOrFail();
    }

    private function role(string $name): Role
    {
        return Role::query()->where('name', $name)->firstOrFail();
    }
}
