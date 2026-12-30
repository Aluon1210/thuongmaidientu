<?php

namespace App\Modules\Nen\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Loai don vi trong cay to chuc.
 * Chi cua hang va kho giu ton kho, phat sinh don hang (tu giai doan 3).
 */
enum OrgUnitType: string implements HasLabel
{
    case Company = 'company';
    case Country = 'country';
    case Chain = 'chain';
    case Region = 'region';
    case Province = 'province';
    case Store = 'store';
    case Warehouse = 'warehouse';

    public function getLabel(): string
    {
        return match ($this) {
            self::Company => 'Doanh nghiệp',
            self::Country => 'Quốc gia',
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
            self::Country => [self::Company],
            self::Chain, self::Province => [self::Country],
            self::Region, self::Store, self::Warehouse => [self::Country, self::Chain, self::Region],
        };
    }
}
