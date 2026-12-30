<?php

namespace Database\Factories;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Doanh nghiep va nuoc Viet Nam do migration tao san, nen factory chi tao don vi ben duoi.
 * Mac dinh la mot chuoi o Viet Nam; dung ->under($parent, $type) cho cap sau.
 *
 * @extends Factory<OrgUnit>
 */
class OrgUnitFactory extends Factory
{
    /** Mac dinh Laravel doan model tu ten factory ra App\OrgUnit (sai), vi model o App\Modules\...; */
    protected $model = OrgUnit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => fn (): int => (int) OrgUnit::query()->where('ma_quoc_gia', 'VN')->value('id'),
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
