<?php

namespace Database\Factories;

use App\Models\OrgUnit;
use App\Modules\Nen\Enums\OrgUnitType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Goc cay (doanh nghiep) do migration tao san, nen factory chi tao don vi con.
 * Mac dinh la mot chuoi ngay duoi goc; dung ->under($parent, $type) cho cap sau.
 *
 * @extends Factory<OrgUnit>
 */
class OrgUnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => fn (): int => (int) OrgUnit::query()->whereNull('parent_id')->value('id'),
            'type' => OrgUnitType::Chain,
            'name' => 'Chuỗi '.fake()->unique()->city(),
            'code' => fake()->unique()->bothify('DV-####'),
            'is_active' => true,
        ];
    }

    public function under(OrgUnit $parent, OrgUnitType $type): static
    {
        return $this->state(fn (): array => [
            'parent_id' => $parent->id,
            'type' => $type,
            'name' => $type->getLabel().' '.fake()->unique()->city(),
        ]);
    }
}
