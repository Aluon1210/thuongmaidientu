<?php

namespace App\Providers\Filament;

use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Models\StaffAssignment;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        // Model co the tu choi xoa (vd vai tro con nguoi giu); mac dinh Filament im lang, nen bao ro.
        DeleteAction::configureUsing(fn (DeleteAction $action): DeleteAction => $action
            ->using(function (Model $record): ?bool {
                try {
                    return DB::transaction(fn (): ?bool => $record->delete());
                } catch (QueryException $loi) {
                    // 23000: khoa ngoai chan vi da co chung tu.
                    return $loi->getCode() === '23000' ? false : throw $loi;
                }
            })
            ->failureNotificationTitle('Không xóa được: dữ liệu này đang được dùng.'));
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandLogo(fn (): View => view('filament.brand-logo'))
            // Luon nen trang (spec nhan-dien-mau-sac): che do toi lam Cherry gan nhu bien mat.
            ->darkMode(false)
            // Khong bat ->login(): trang dang nhap rieng cua Filament bo qua xac thuc hai lop cua Fortify.
            // Chua dang nhap thi ve route('login').
            // Tao/sua ban ghi trong mot transaction: vd tao nhan vien ma phan cong bi tu choi
            // thi khong de lai tai khoan thieu phan cong.
            ->databaseTransactions()
            // Chuong thong bao (don moi), tu lam moi moi 30 giay.
            ->databaseNotifications()
            // Ho so nam ngoai trang quan tri.
            ->userMenuItems([
                Action::make('hoSo')->label('Hồ sơ của tôi')->icon(Heroicon::OutlinedUserCircle)
                    ->url(fn (): string => route('profile.edit')),
            ])
            ->colors([
                // Cherry lam mau nhan (spec nhan-dien-mau-sac): 600 = #a9566a, 700 = #873d52. 500 dat toi de nut chinh chon
                // nen 600 chu trang (ButtonComponentColorMap). Tu dat vi Color::hex
                // sinh bang mau qua tuoi so voi Cherry tram.
                'primary' => [
                    50 => 'oklch(0.977 0.009 6)', 100 => 'oklch(0.95 0.02 6)', 200 => 'oklch(0.905 0.038 6)',
                    300 => 'oklch(0.84 0.06 6)', 400 => 'oklch(0.753 0.085 6)', 500 => 'oklch(0.575 0.11 6)',
                    600 => 'oklch(0.5585 0.1104 6)', 700 => 'oklch(0.4631 0.1035 4.1)', 800 => 'oklch(0.4 0.09 4)',
                    900 => 'oklch(0.35 0.075 4)', 950 => 'oklch(0.25 0.055 4)',
                ],
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverResources(in: app_path('Modules/KhachHang/Filament/Resources'), for: 'App\Modules\KhachHang\Filament\Resources')
            ->discoverResources(in: app_path('Modules/BaoHanh/Filament/Resources'), for: 'App\Modules\BaoHanh\Filament\Resources')
            ->discoverResources(in: app_path('Modules/NoiDung/Filament/Resources'), for: 'App\Modules\NoiDung\Filament\Resources')
            ->discoverResources(in: app_path('Modules/DonTrucTuyen/Filament/Resources'), for: 'App\Modules\DonTrucTuyen\Filament\Resources')
            ->discoverResources(in: app_path('Modules/Nen/Filament/Resources'), for: 'App\Modules\Nen\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // Khai ro tung mo-dun: dung dau * thi Filament ghep sai ten lop tren Windows.
            ->discoverPages(in: app_path('Modules/BanTaiQuay/Filament/Pages'), for: 'App\Modules\BanTaiQuay\Filament\Pages')
            ->discoverPages(in: app_path('Modules/BaoCao/Filament/Pages'), for: 'App\Modules\BaoCao\Filament\Pages')
            ->discoverPages(in: app_path('Modules/HoaDonVanHanh/Filament/Pages'), for: 'App\Modules\HoaDonVanHanh\Filament\Pages')
            ->discoverPages(in: app_path('Modules/Kho/Filament/Pages'), for: 'App\Modules\Kho\Filament\Pages')
            ->discoverPages(in: app_path('Modules/Nen/Filament/Pages'), for: 'App\Modules\Nen\Filament\Pages')
            ->discoverPages(in: app_path('Modules/ThanhToan/Filament/Pages'), for: 'App\Modules\ThanhToan\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->discoverWidgets(in: app_path('Modules/BaoCao/Filament/Widgets'), for: 'App\Modules\BaoCao\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            // Persistent: chay ca voi request Livewire (luu form, bam nut), de quyen
            // luon tinh theo don vi dang lam viec.
            ->authMiddleware([
                Authenticate::class,
                SetActiveOrgUnit::class,
            ], isPersistent: true)
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn (): View|string => self::activeUnitSwitcher())
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): View => view('components.chon-ngon-ngu'))
            // Duoi 640px thanh tren cung chi giu bon thu (VH-18): chon don vi len dau thanh ben, chon ngon ngu
            // vao menu tai khoan. Ca hai ban deu co trong trang, filament/nut-bam an ban thua theo be rong.
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn (): View|string => self::activeUnitSwitcher(thanhBen: true))
            ->renderHook(PanelsRenderHook::USER_MENU_PROFILE_AFTER, fn (): View => view('filament.ngon-ngu-tai-khoan'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('partials.ngon-ngu'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.bai-viet-assets'))
            // Khong de ky hieu tien bi rot xuong dong trong o so lieu.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => new HtmlString('<style>.fi-wi-stats-overview-stat-value{white-space:nowrap}</style>'))
            ->navigationGroups(['Bán hàng', 'Hàng hóa', 'Kho', 'Tổ chức', 'Báo cáo', 'Hệ thống'])
            ->plugins([
                // Trang quan ly vai tro va quyen: chu doanh nghiep tu tao them vai tro o day.
                FilamentShieldPlugin::make()
                    ->navigationGroup('Hệ thống')
                    ->navigationLabel('Vai trò')
                    ->navigationSort(1),
            ]);
    }

    private static function activeUnitSwitcher(bool $thanhBen = false): View|string
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return '';
        }

        return view('filament.active-unit-switcher', [
            'thanhBen' => $thanhBen,
            'assignments' => $user->assignments()
                ->with(['orgUnit', 'role'])
                ->get()
                ->sortBy(fn (StaffAssignment $assignment): int => $assignment->orgUnit->_lft)
                ->values(),
            'activeId' => (int) getPermissionsTeamId(),
        ]);
    }
}
