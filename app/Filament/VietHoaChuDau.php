<?php

namespace App\Filament;

use Illuminate\Support\Str;

/**
 * VH-18: tieu de trang chi viet hoa chu dau cau ("San pham"), thay cho kieu viet hoa moi chu cua Filament.
 * Tat $hasTitleCaseModelLabel thi khong du: nhan khai chu thuong se hien nguyen chu thuong.
 */
trait VietHoaChuDau
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
