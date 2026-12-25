<?php

namespace App\Support;

use App\Filament\Resources\PhieuKiemKe\PhieuKiemKeResource;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Nhac kiem ke moi nua thang: ngay 1-15 va 16-cuoi thang, gio Viet Nam (thiet ke: kho-12).
 */
final class NhacKiemKe
{
    public const GIO = 'Asia/Ho_Chi_Minh';

    private const QUYEN = 'Create:PhieuKiemKe';

    /** @return array{CarbonImmutable, CarbonImmutable} [dau, cuoi) theo gio Viet Nam; $lui = 1 la ky truoc */
    public static function ky(int $lui = 0): array
    {
        $nay = CarbonImmutable::now(self::GIO);
        $dau = $nay->day <= 15 ? $nay->startOfMonth() : $nay->startOfMonth()->addDays(15);
        for (; $lui > 0; $lui--) {
            $truoc = $dau->subDay();
            $dau = $truoc->day <= 15 ? $truoc->startOfMonth() : $truoc->startOfMonth()->addDays(15);
        }

        return [$dau, $dau->day === 1 ? $dau->addDays(15) : $dau->startOfMonth()->addMonth()];
    }

    /**
     * Cua hang dang hoat dong chua co phieu kiem ke da gui (cho duyet hoac hoan thanh) lap trong ky.
     *
     * @param  Builder<OrgUnit>  $donVi
     * @return Builder<OrgUnit>
     */
    public static function chuaKiemKe(Builder $donVi, int $lui = 0): Builder
    {
        [$dau, $cuoi] = self::ky($lui);

        return $donVi->where('org_units.type', OrgUnitType::Store->value)
            ->where('org_units.is_active', true)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('phieu_kiem_ke')
                ->whereColumn('phieu_kiem_ke.don_vi_id', 'org_units.id')
                ->where('loai', 'kiem_ke')
                ->whereIn('trang_thai', ['cho_duyet', 'hoan_thanh'])
                ->where('phieu_kiem_ke.created_at', '>=', $dau->utc())
                ->where('phieu_kiem_ke.created_at', '<', $cuoi->utc()));
    }

    /** Bao chuong cho nguoi duoc lap phieu ngay tai cua hang chua lam; cap tren xem o trang Tong quan. */
    public static function gui(): int
    {
        $soCuaHang = 0;

        foreach (self::chuaKiemKe(OrgUnit::query())->get() as $cuaHang) {
            $nguoi = User::query()->where('is_active', true)
                ->whereHas('assignments', fn (Builder $q) => $q->where('org_unit_id', $cuaHang->id)
                    ->whereHas('role.permissions', fn (Builder $p) => $p->where('name', self::QUYEN)))
                ->get();
            if ($nguoi->isEmpty()) {
                continue;
            }

            // sendNow: thong bao cua Filament mac dinh vao hang doi, du an chua chay tien trinh hang doi.
            NotificationFacade::sendNow($nguoi, Notification::make()
                ->title('Nhắc kiểm kê')
                ->body($cuaHang->name.' chưa gửi phiếu kiểm kê kỳ này.')
                ->actions([Action::make('xem')->label('Mở kiểm kê')->url(PhieuKiemKeResource::getUrl('index', panel: 'admin'))->markAsRead()])
                ->toDatabase());
            $soCuaHang++;
        }

        return $soCuaHang;
    }
}
