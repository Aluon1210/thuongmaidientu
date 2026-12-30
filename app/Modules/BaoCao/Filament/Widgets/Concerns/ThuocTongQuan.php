<?php

namespace App\Modules\BaoCao\Filament\Widgets\Concerns;

use App\Modules\BaoCao\Support\BangTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Phan chung cua cac thanh phan tren bang tong quan: quyen xem, bo loc cua trang va pham vi don vi.
 */
trait ThuocTongQuan
{
    use InteractsWithPageFilters;

    /** Filament goi lai o moi yeu cau Livewire nen goi thang thanh phan cung bi chan. */
    public static function canView(): bool
    {
        return self::duocXem(self::KHOI);
    }

    private static function duocXem(string $khoi): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return BangTongQuan::co($user, $khoi);
    }

    private static function viecTruoc(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return BangTongQuan::viecTruoc($user);
    }

    /** @return array<string, mixed> */
    private function loc(): array
    {
        return $this->pageFilters ?? [];
    }

    /** Tien te cua nuoc dang xem. */
    private function tienTe(): string
    {
        /** @var User $user */
        $user = Auth::user();

        return PhamViTien::tienTe($user);
    }

    /** @return Builder<OrgUnit> chi lay cot id, de dung trong whereIn */
    private function donViTinhSo(): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return BaoCaoBanHang::phamVi($user, $this->loc())->select('org_units.id');
    }
}
