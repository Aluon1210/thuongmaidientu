<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Doanh so cua nguoi dang dang nhap: chi loc theo nguoi dang nhap, khong nhan ma nguoi tu duong dan.
 * Cach tinh dung chung voi BC-04 (the BC-01), da tru don tra. Bang theo nhan vien cho quan ly nam o
 * trang rieng DoanhSoNhanVien.
 */
class DoanhSoCuaToi extends Page
{
    protected static ?string $slug = 'doanh-so-cua-toi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Doanh số của tôi';

    protected static ?string $title = 'Doanh số của tôi';

    protected string $view = 'filament.pages.doanh-so-cua-toi';

    #[Url]
    public string $ky = 'thang-nay';

    #[Url]
    public string $tu = '';

    #[Url]
    public string $den = '';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->is_active && $user->assignments()->exists();
    }

    /** @return array<string, mixed> */
    public function loc(): array
    {
        return ['ky' => $this->ky, 'tu' => $this->tu, 'den' => $this->den];
    }

    /** @return array{so_don: int, tien: int} */
    public function cuaToi(): array
    {
        /** @var User $user */
        $user = Auth::user();

        $hang = BaoCaoBanHang::theoNguoiBan(
            BaoCaoBanHang::donHoanThanh($this->loc()),
            User::query()->whereKey($user->id),
        )->firstOrFail();

        return ['so_don' => (int) $hang['so_don'], 'tien' => (int) $hang['tien']];
    }
}
