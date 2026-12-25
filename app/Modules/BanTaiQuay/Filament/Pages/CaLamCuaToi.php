<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Mo va dong ca cua chinh minh (QUAY-01). Moi luat nam o CaLamViec.
 */
class CaLamCuaToi extends Page
{
    protected static ?string $slug = 'ca-lam';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?int $navigationSort = -1;

    protected static ?string $navigationLabel = 'Ca làm';

    protected static ?string $title = 'Ca làm';

    protected string $view = 'filament.pages.ca-lam-cua-toi';

    public string $tienDauCa = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(CaLamViec::QUYEN) === true;
    }

    public function mo(): void
    {
        $tien = trim($this->tienDauCa);

        // "500.000" la nam tram nghin. Chi bo dau khi nhom du ba chu so, con lai de may chu tu choi.
        if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $tien) === 1) {
            $tien = str_replace(['.', ','], '', $tien);
        }

        app(CaLamViec::class)->mo(self::nguoi(), $tien);

        $this->tienDauCa = '';
        Notification::make()->success()->title('Đã mở ca.')->send();
    }

    public function dongCaAction(): Action
    {
        return Action::make('dongCa')
            ->label('Đóng ca')
            ->color('danger')
            ->size(Size::ExtraLarge)
            ->requiresConfirmation()
            ->modalHeading('Đóng ca?')
            ->modalDescription('Đóng rồi thì không bán được cho đến khi mở ca mới.')
            // CaLamViec tu mo giao dich.
            ->databaseTransaction(false)
            ->action(function (array $arguments): void {
                try {
                    // Dung ca dang hien tren man hinh, khong phai "ca dang mo" luc bam.
                    app(CaLamViec::class)->dong(self::nguoi(), (int) ($arguments['ca'] ?? 0));
                    Notification::make()->success()->title('Đã đóng ca.')->send();
                } catch (ValidationException|AuthorizationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->send();
                }
            });
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        try {
            $cuaHang = app(CaLamViec::class)->cuaHangDangLam(self::nguoi());
        } catch (AuthorizationException $loi) {
            $cuaHang = null;
            $lyDo = $loi->getMessage();
        }

        return ['ca' => app(CaLamViec::class)->dangMo(self::nguoi()), 'cuaHang' => $cuaHang, 'lyDo' => $lyDo ?? null];
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
