<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Loai don vi trong cay to chuc.
 * Chi cua hang va kho giu ton kho, phat sinh don hang (tu giai doan 3).
 */
enum OrgUnitType: string implements HasLabel
{
    case Company = 'company';
    case Chain = 'chain';
    case Region = 'region';
    case Province = 'province';
    case Store = 'store';
    case Warehouse = 'warehouse';

    public function getLabel(): string
    {
        return match ($this) {
            self::Company => 'Doanh nghiệp',
            self::Chain => 'Chuỗi',
            self::Region => 'Vùng / Chi nhánh',
            self::Province => 'Tỉnh / Thành phố',
            self::Store => 'Cửa hàng',
            self::Warehouse => 'Kho',
        };
    }

    /**
     * Loai don vi duoc phep lam don vi cha cua loai nay.
     *
     * @return list<self>
     */
    public function allowedParents(): array
    {
        return match ($this) {
            self::Company => [],
            self::Chain, self::Province => [self::Company],
            self::Region, self::Store, self::Warehouse => [self::Company, self::Chain, self::Region],
        };
    }

    public function canHaveChildren(): bool
    {
        return $this->allowedChildren() !== [];
    }

    /**
     * @return list<self>
     */
    public function allowedChildren(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $child): bool => in_array($this, $child->allowedParents(), true),
        ));
    }
}
