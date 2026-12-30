<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Don tai quay cua ca dang mo va nut huy don (QUAY-08). Moi luat nam o HuyDonTaiQuay.
 */
class DonTrongCa extends Page
{
    protected static ?string $slug = 'don-trong-ca';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Đơn trong ca';

    protected static ?string $title = 'Đơn trong ca';

    protected string $view = 'filament.pages.don-trong-ca';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(CaLamViec::QUYEN) === true;
    }

    public function huyDonAction(): Action
    {
        return Action::make('huyDon')
            ->label('Hủy đơn')
            ->color('danger')
            ->outlined()
            ->size(Size::Large)
            ->modalHeading('Hủy đơn đã thu tiền?')
            ->modalDescription('Hàng trở về kho, tiền trả lại khách từ két, quản lý được báo. Không hoàn tác được.')
            ->modalSubmitActionLabel('Hủy đơn')
            ->modalCancelActionLabel('Không hủy')
            ->schema([Textarea::make('ly_do')->label('Lý do hủy')->required()->maxLength(255)->rows(3)])
            // HuyDonTaiQuay tu mo giao dich.
            ->databaseTransaction(false)
            ->action(function (array $data, array $arguments): void {
                try {
                    app(HuyDonTaiQuay::class)->huy(self::nguoi(), (int) ($arguments['don'] ?? 0), (string) $data['ly_do']);
                    Notification::make()->success()->title('Đã hủy đơn. Trả lại tiền cho khách.')->send();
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
            return ['cuaHang' => null, 'lyDo' => $loi->getMessage()];
        }

        $ca = app(CaLamViec::class)->dangMo(self::nguoi());
        if ($ca === null || $ca->don_vi_id !== $cuaHang->id) {
            return ['cuaHang' => null, 'lyDo' => $ca === null ? 'Bạn chưa mở ca.' : 'Ca đang mở ở '.$ca->donVi->name.', không phải nơi bạn đang làm.'];
        }

        // shortcut: hien het don cua ca; phan trang khi mot ca co vai tram don.
        $don = DonHang::query()->with('chiTiet')
            ->where('kenh', 'tai_quay')
            ->whereIn('id', fn ($q) => $q->select('don_hang_id')->from('thanh_toan')->where('ca_lam_id', $ca->id))
            ->orderByDesc('id')
            ->get();

        // Don co tra khac tien mat thi ghi ro tung khoan, de thu ngan biet hoan lai bang gi.
        $cachTra = DB::table('thanh_toan')->whereIn('don_hang_id', $don->modelKeys())->where('so_tien', '!=', 0)->orderBy('id')->get()
            ->groupBy('don_hang_id')
            // Don da huy co them dong am: chi giu khoan cung dau voi don.
            ->map(fn ($khoan, $id) => $khoan->filter(fn ($k) => ($k->so_tien > 0) === ($don->find($id)?->tong_tien > 0)))
            ->filter(fn ($khoan) => $khoan->contains(fn ($k) => $k->hinh_thuc !== 'tien_mat'))
            ->map(fn ($khoan) => $khoan->map(fn ($k) => (GhiThanhToan::TAI_QUAY[$k->hinh_thuc] ?? $k->hinh_thuc).' '.TienIch::tien(abs((int) $k->so_tien), OrgUnit::tienTeCua($cuaHang->id)).match ($k->trang_thai) {
                'cho_thanh_toan' => ' (chờ duyệt)', 'da_duyet' => ' (đã duyệt, chưa đưa tiền)', 'that_bai' => ' (đã hủy)', default => ''
            })->implode(' · '));

        $daCoTra = DB::table('don_hang')->whereIn('don_goc_id', $don->modelKeys())->pluck('don_goc_id')->map(intval(...))->all();

        return ['cuaHang' => $cuaHang, 'ca' => $ca, 'don' => $don, 'cachTra' => $cachTra, 'daCoTra' => $daCoTra];
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
