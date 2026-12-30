<?php

namespace Tests\Feature;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/**
 * Quy tac dat don vi trong cay (OrgUnit::ensureValidPlacement).
 */
class DatDonViTrongCayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    public function test_each_type_can_only_be_placed_under_its_allowed_parents(): void
    {
        // Bang ghi tay, khong lay tu allowedParents() de kiem thu khong tu xac nhan ma.
        $allowed = [
            'chain' => ['country'],
            'province' => ['country'],
            'region' => ['country', 'chain', 'region'],
            'store' => ['country', 'chain', 'region'],
            'warehouse' => ['country', 'chain', 'region'],
        ];
        $parents = [
            'company' => 'DN',
            'country' => 'VN',
            'chain' => 'A',
            'region' => 'A-MB',
            'province' => 'T-HN',
            'store' => 'A01',
            'warehouse' => 'A-KHO',
        ];

        foreach ($allowed as $child => $allowedParents) {
            foreach ($parents as $parent => $code) {
                $placed = $this->saves(fn () => OrgUnit::query()->create([
                    'name' => "{$child} dưới {$parent}",
                    'code' => "X-{$child}-{$parent}",
                    'type' => OrgUnitType::from($child),
                    'parent_id' => $this->unit($code)->id,
                ]));

                $this->assertSame(in_array($parent, $allowedParents, true), $placed, "{$child} dưới {$parent}");
            }

            $this->assertFalse($this->saves(fn () => OrgUnit::query()->create([
                'name' => "{$child} không có cha",
                'code' => "X-{$child}",
                'type' => OrgUnitType::from($child),
            ])), "{$child} không có cha");
        }
    }

    public function test_company_is_the_single_root(): void
    {
        $this->assertFalse($this->saves(fn () => OrgUnit::query()->create([
            'name' => 'Doanh nghiệp hai', 'code' => 'DN2', 'type' => OrgUnitType::Company,
        ])), 'Gốc thứ hai');

        $this->assertFalse($this->saves(fn () => OrgUnit::query()->create([
            'name' => 'Doanh nghiệp con', 'code' => 'DN3', 'type' => OrgUnitType::Company, 'parent_id' => $this->unit('A')->id,
        ])), 'Doanh nghiệp có cha');
    }

    public function test_existing_unit_cannot_move_to_wrong_parent_or_change_type(): void
    {
        $this->assertFalse($this->saves(fn () => $this->unit('A02')->update(['parent_id' => $this->unit('A01')->id])));
        $this->assertFalse($this->saves(fn () => $this->unit('A02')->update(['type' => OrgUnitType::Warehouse])));
        $this->assertTrue($this->saves(fn () => $this->unit('A02')->update(['parent_id' => $this->unit('B')->id])));
    }

    public function test_only_a_store_can_be_linked_to_a_province(): void
    {
        $province = $this->unit('T-HN')->id;

        $this->assertFalse($this->saves(fn () => $this->unit('A-KHO')->update(['province_id' => $province])), 'Kho gắn tỉnh');
        $this->assertFalse($this->saves(fn () => $this->unit('A01')->update(['province_id' => $this->unit('A')->id])), 'Gắn vào chuỗi');
    }

    private function saves(callable $save): bool
    {
        try {
            $save();

            return true;
        } catch (LogicException) {
            return false;
        }
    }

    private function unit(string $code): OrgUnit
    {
        return OrgUnit::query()->where('code', $code)->firstOrFail();
    }
}
