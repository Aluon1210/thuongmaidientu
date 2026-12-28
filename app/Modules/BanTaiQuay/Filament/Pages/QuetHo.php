<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Support\GhepQuet;
use App\Modules\BanTaiQuay\Support\GioQuay;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\Nen\Models\User;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * Trang quet ho tren dien thoai (quay-quet-bang-dien-thoai): vao bang ma QR tren man Ban hang,
 * quet hang vao gio cua quay do. Chi them hang, khong thu tien.
 */
class QuetHo extends Page
{
    protected static ?string $slug = 'quet-ho';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Quét hộ';

    protected string $view = 'filament.pages.quet-ho';

    #[Locked]
    public string $ma = '';

    /** @var list<array{ok: bool, cau: string}> vai lan quet gan nhat, moi nhat dau tien */
    #[Locked]
    public array $vuaQuet = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->can(CaLamViec::QUYEN) === true;
    }

    public function mount(): void
    {
        $this->ma = (string) request()->query('ma', '');
    }

    /** @return array{ok: bool, cau: string} */
    public function quet(string $maHang): array
    {
        $nguoi = self::nguoi();

        try {
            $ghep = GhepQuet::mo($this->ma, $nguoi);
            $kq = HangTaiQuay::quet($nguoi, mb_substr($maHang, 0, 255));
            $kq = $kq['hang'] === null
                ? ['ok' => false, 'cau' => 'Chưa thêm · '.$kq['loi']]
                : GioQuay::dat($nguoi, $ghep['khoa'], $kq['hang']['bien_the_id'], fn (int $cu): int => $cu + 1, $nguoi->name);
        } catch (AuthorizationException $loi) {
            $kq = ['ok' => false, 'cau' => $loi->getMessage()];
        }

        $this->vuaQuet = array_slice([$kq, ...$this->vuaQuet], 0, 5);

        return $kq;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        try {
            return ['ghep' => GhepQuet::mo($this->ma, self::nguoi()), 'lyDo' => null];
        } catch (AuthorizationException $loi) {
            return ['ghep' => null, 'lyDo' => $loi->getMessage()];
        }
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
