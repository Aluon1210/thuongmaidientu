<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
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

    public string $demDuoc = '';

    public string $ghiChu = '';

    #[Locked]
    public string $ketQua = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(CaLamViec::QUYEN) === true;
    }

    public function mo(): void
    {
        app(CaLamViec::class)->mo(self::nguoi(), self::so($this->tienDauCa));

        $this->reset('tienDauCa', 'ketQua');
        Notification::make()->success()->title('Đã mở ca.')->send();
    }

    public function nhanThuHo(int $khoan): void
    {
        try {
            app(CaLamViec::class)->nhanThuHo(self::nguoi(), $khoan);
            Notification::make()->success()->title('Đã nhận tiền vào ca.')->send();
        } catch (ValidationException|AuthorizationException $loi) {
            Notification::make()->danger()->title($loi->getMessage())->send();
        }
    }

    public function dongCaAction(): Action
    {
        return Action::make('dongCa')
            ->label('Đóng ca')
            ->color('danger')
            ->size(Size::ExtraLarge)
            ->requiresConfirmation()
            ->modalHeading('Đóng ca?')
            ->modalDescription(fn (array $arguments): string => $this->tomTat((int) ($arguments['ca'] ?? 0)).' Đóng rồi thì không bán được cho đến khi mở ca mới, và không sửa được số đã đếm.')
            // CaLamViec tu mo giao dich.
            ->databaseTransaction(false)
            ->action(function (array $arguments): void {
                try {
                    // Dung ca dang hien tren man hinh, khong phai "ca dang mo" luc bam.
                    $ca = app(CaLamViec::class)->dong(self::nguoi(), (int) ($arguments['ca'] ?? 0), self::so($this->demDuoc), $this->ghiChu);
                    $this->reset('demDuoc', 'ghiChu');
                    // So luc chot co the khac so vua xem neu co khoan moi vao ca.
                    $tienTe = OrgUnit::tienTeCua($ca->don_vi_id);
                    $this->ketQua = 'Đã đóng ca. Dự kiến '.TienIch::tien((int) $ca->tien_mat_du_kien, $tienTe).', đếm được '.TienIch::tien((int) $ca->tien_mat_dem_duoc, $tienTe).'. '.CaLam::chenhLech($ca->tien_mat_du_kien, $ca->tien_mat_dem_duoc, $tienTe).'. Chờ quản lý xác nhận.';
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

        $ca = app(CaLamViec::class)->dangMo(self::nguoi());
        $duKien = $ca === null ? null : app(CaLamViec::class)->duKien($ca);

        $thuHo = $cuaHang === null ? collect() : app(CaLamViec::class)->thuHoChuaVaoCa(self::nguoi());

        return ['thuHo' => $thuHo, 'ca' => $ca, 'cuaHang' => $cuaHang, 'lyDo' => $lyDo ?? null, 'duKien' => $duKien, 'chenh' => $this->chenh($duKien)];
    }

    private function tienTe(): string
    {
        return OrgUnit::tienTeCua(app(CaLamViec::class)->dangMo(self::nguoi())?->don_vi_id);
    }

    /** Thua thieu theo so dang go; null khi chua go hoac go sai. */
    private function chenh(?int $duKien): ?string
    {
        $dem = filter_var(self::so($this->demDuoc), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $duKien === null || $dem === false ? null : CaLam::chenhLech($duKien, $dem, $this->tienTe());
    }

    private function tomTat(int $ca): string
    {
        $dangMo = app(CaLamViec::class)->dangMo(self::nguoi());
        $duKien = $dangMo?->id === $ca ? app(CaLamViec::class)->duKien($dangMo) : null;
        $chenh = $this->chenh($duKien);

        return $chenh === null ? 'Chưa nhập số tiền đếm được.' : 'Dự kiến '.TienIch::tien((int) $duKien, $this->tienTe()).'. '.$chenh.'.';
    }

    /** "500.000" la nam tram nghin. Chi bo dau khi nhom du ba chu so, con lai de may chu tu choi. */
    private static function so(string $nhap): string
    {
        $nhap = trim($nhap);

        return preg_match('/^\d{1,3}([.,]\d{3})+$/', $nhap) === 1 ? str_replace(['.', ','], '', $nhap) : $nhap;
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
