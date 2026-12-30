<?php

namespace App\Support;

use App\Actions\ChuyenKho;
use App\Actions\KiemKe;
use App\Actions\NhapHang;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Filament\Resources\PhieuKiemKe\PhieuKiemKeResource;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\PhieuChuyenKho;
use App\Models\PhieuKiemKe;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Phieu kho dang cho ma nguoi nay duyet duoc va mo duoc (the KHO-07). Luat duyet nam o choDuyet() cua tung lop nghiep vu.
 * Khong tra gia von; tong tien phieu nhap chi tra cho nguoi co Xem:GiaVon.
 */
class ChoDuyet
{
    /** Ten loai (nhu loai_chung_tu cua so kho) => [nhan, phan sau ten quyen, lop nghiep vu, trang mot phieu]. */
    public const LOAI = [
        'phieu_nhap_hang' => ['Nhập hàng', 'PhieuNhapHang', NhapHang::class, PhieuNhapHangResource::class],
        'phieu_chuyen_kho' => ['Chuyển kho', 'PhieuChuyenKho', ChuyenKho::class, PhieuChuyenKhoResource::class],
        'phieu_kiem_ke' => ['Kiểm kê', 'PhieuKiemKe', KiemKe::class, PhieuKiemKeResource::class],
    ];

    /**
     * Cu nhat truoc, phan trang o co so du lieu.
     *
     * @return LengthAwarePaginator<string, array{khoa: string, loai: string, ten_loai: string, id: int, noi: string, nguoi_lap: string, cho_tu: CarbonImmutable, tong_tien: int|null, tien_te: string, url: string}>
     */
    public static function trang(User $nguoi, int $moiTrang = 20, ?int $trang = null): LengthAwarePaginator
    {
        $dong = self::truyVan($nguoi)->orderBy('cho_tu')->orderBy('loai')->orderBy('id')
            ->paginate(max(1, min($moiTrang, 100)), ['*'], 'page', $trang);

        $muc = collect($dong->items());
        $noi = OrgUnit::query()->whereKey($muc->pluck('don_vi_id')->merge($muc->pluck('den_don_vi_id'))->filter()->unique()->all())->pluck('name', 'id');
        $ten = User::query()->whereKey($muc->pluck('nguoi_tao_id')->unique()->all())->pluck('name', 'id');

        return $dong->setCollection($muc->mapWithKeys(function (\stdClass $d) use ($noi, $ten): array {
            [$nhan, , , $trangPhieu] = self::LOAI[$d->loai];
            $khoa = $d->loai.'-'.$d->id;

            return [$khoa => [
                'khoa' => $khoa,
                'loai' => (string) $d->loai,
                'ten_loai' => $nhan,
                'id' => (int) $d->id,
                'noi' => $noi[$d->don_vi_id].($d->den_don_vi_id === null ? '' : ' → '.$noi[$d->den_don_vi_id]),
                'nguoi_lap' => (string) $ten[$d->nguoi_tao_id],
                'cho_tu' => CarbonImmutable::parse($d->cho_tu, 'UTC'),
                'tong_tien' => $d->tong_tien === null ? null : (int) $d->tong_tien,
                'tien_te' => OrgUnit::tienTeCua((int) $d->don_vi_id),
                'url' => $trangPhieu::getUrl('view', ['record' => $d->id], panel: 'admin'),
            ]];
        }));
    }

    /**
     * Chuong cho nguoi duyet; goi sau khi ham nghiep vu tra ve. Gui loi khong duoc lam hong viec luu phieu.
     * sendNow: thong bao cua Filament mac dinh vao hang doi, du an chua chay tien trinh hang doi.
     */
    public static function bao(PhieuNhapHang|PhieuChuyenKho|PhieuKiemKe $phieu): void
    {
        if ($phieu->trang_thai !== 'cho_duyet') {
            return;
        }

        rescue(function () use ($phieu): void {
            [$nhan, , $lop, $trang] = self::LOAI[$phieu->getMorphClass()];
            // Nguoi nhan dang lam o don vi khac phai chuyen don vi moi mo duoc, nen ghi ro noi.
            $noi = $phieu instanceof PhieuChuyenKho ? $phieu->tuDonVi->name.' → '.$phieu->denDonVi->name : $phieu->donVi->name;

            NotificationFacade::sendNow(app($lop)->nguoiNhanBao($phieu), Notification::make()
                ->title($nhan.' chờ duyệt #'.$phieu->id)
                ->body($noi)
                ->actions([Action::make('xem')->label('Xem phiếu')->url($trang::getUrl('view', ['record' => $phieu->id], panel: 'admin'))->markAsRead()])
                ->toDatabase());
        });
    }

    public static function dem(User $nguoi): int
    {
        return self::truyVan($nguoi)->count();
    }

    private static function truyVan(User $nguoi): Builder
    {
        $gop = null;

        foreach (self::LOAI as $loai => [, $quyen, $lop]) {
            $phan = app($lop)->choDuyet($nguoi);

            // Trang mot phieu doi quyen xem o vai tro dang lam: thieu thi khong liet ke, tranh bam vao bi tu choi.
            if (! $nguoi->can("ViewAny:{$quyen}") || ! $nguoi->can("View:{$quyen}")) {
                $phan->whereRaw('1 = 0');
            }

            $cot = match ($loai) {
                'phieu_nhap_hang' => 'don_vi_id, null as den_don_vi_id, '.($nguoi->can('Xem:GiaVon') ? 'tong_tien' : 'null as tong_tien'),
                'phieu_chuyen_kho' => 'tu_don_vi_id as don_vi_id, den_don_vi_id, null as tong_tien',
                default => 'don_vi_id, null as den_don_vi_id, null as tong_tien',
            };
            $phan = $phan->toBase()->selectRaw("'{$loai}' as loai, id, nguoi_tao_id, updated_at as cho_tu, {$cot}");
            $gop = $gop === null ? $phan : $gop->unionAll($phan);
        }

        return DB::query()->fromSub($gop, 'cho_duyet');
    }
}
