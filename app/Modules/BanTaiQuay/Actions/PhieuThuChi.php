<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\TienIch;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Phieu thu, chi, nop tien mat cua cua hang (QUAY-17). Noi duy nhat ghi bang phieu_thu_chi.
 * Moi thao tac khoa dong ca truoc (nhu ban hang), nen dong ca khong bo lot phieu.
 */
class PhieuThuChi
{
    public const QUYEN_LAP = 'Lap:PhieuThuChi';

    public const LOAI = ['thu' => 'Phiếu thu', 'chi' => 'Phiếu chi', 'nop_ve_cong_ty' => 'Nộp về công ty'];

    public function __construct(private CaLamViec $ca, private QuyTacDuyet $quyTac, private BusinessSettings $caiDat) {}

    /**
     * Lap phieu vao mot ca dang mo. $maLap giong nhau thi tra lai phieu da lap. Khong goi trong giao dich.
     *
     * @return int id phieu
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function lap(User $nguoi, int $ca, string $loai, mixed $soTien, string $lyDo, string $maLap): int
    {
        $can = CaLam::query()->find($ca);
        if ($can === null || ! $nguoi->can(self::QUYEN_LAP) || ! OrgUnit::queryVisibleTo($nguoi)->whereKey($can->don_vi_id)->exists()) {
            throw new AuthorizationException('Bạn không được lập phiếu cho cửa hàng này.');
        }

        $tien = filter_var($soTien, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1_000_000_000_000]]);
        $lyDo = trim($lyDo);
        if (! isset(self::LOAI[$loai])) {
            $this->tuChoi('loai', 'Loại phiếu không đúng.');
        }
        if ($tien === false) {
            $this->tuChoi('so_tien', 'Số tiền là số nguyên lớn hơn 0.');
        }
        if ($lyDo === '' || mb_strlen($lyDo) > 255) {
            $this->tuChoi('ly_do', 'Ghi lý do, tối đa 255 ký tự.');
        }
        if (! Str::isUuid($maLap)) {
            $this->tuChoi('ma_lap', 'Mở lại biểu mẫu rồi lập.');
        }

        $muc = match ($loai) {
            'chi' => $this->caiDat->phieu_chi_can_duyet,
            'nop_ve_cong_ty' => $this->caiDat->phieu_nop_can_duyet,
            default => null,
        };
        $choDuyet = $muc !== null && $tien > $muc && ! $nguoi->isOwner();

        [$id, $moi] = DB::transaction(function () use ($nguoi, $ca, $loai, $tien, $lyDo, $maLap, $choDuyet): array {
            $khoa = CaLam::query()->lockForUpdate()->findOrFail($ca);

            $cu = DB::table('phieu_thu_chi')->where('ma_lap', $maLap)->value('id');
            if ($cu !== null) {
                return [(int) $cu, false];
            }

            $this->kiemKet($khoa, $loai, $tien);

            $id = DB::table('phieu_thu_chi')->insertGetId([
                'don_vi_id' => $khoa->don_vi_id,
                'ca_lam_id' => $khoa->id,
                'loai' => $loai,
                'so_tien' => $tien,
                'ly_do' => $lyDo,
                'trang_thai' => $choDuyet ? 'cho_duyet' : 'da_duyet',
                'nguoi_lap_id' => $nguoi->id,
                'duyet_luc' => $choDuyet ? null : now(),
                'ma_lap' => $maLap,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->nhatKy($nguoi, 'lap_phieu_thu_chi', 'Lập '.mb_strtolower(self::LOAI[$loai]), ['phieu' => $id, 'so_tien' => $tien, 'ly_do' => $lyDo, 'ca_lam' => $khoa->id]);

            return [$id, true];
        }, 5);

        if ($moi && $choDuyet) {
            $this->baoNguoiDuyet($can->donVi, $nguoi, self::LOAI[$loai], $tien, $lyDo);
        }

        return $id;
    }

    /**
     * Dong y hoac tu choi phieu dang cho duyet. Dong y chi khi ca con mo, de so da chot luc dong ca khong doi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function duyet(User $nguoi, int $phieu, bool $dongY = true): void
    {
        // Don vi, ca va nguoi lap cua phieu khong doi nen kiem quyen truoc giao dich.
        $can = DB::table('phieu_thu_chi')->where('id', $phieu)->first() ?? $this->tuChoi('phieu', 'Không tìm thấy phiếu.');
        $this->quyTac->kiem($nguoi, OrgUnit::query()->whereKey($can->don_vi_id)->firstOrFail(), (int) $can->nguoi_lap_id);

        DB::transaction(function () use ($nguoi, $can, $dongY): void {
            $ca = CaLam::query()->whereKey($can->ca_lam_id)->lockForUpdate()->firstOrFail();

            if (DB::table('phieu_thu_chi')->where('id', $can->id)->lockForUpdate()->value('trang_thai') !== 'cho_duyet') {
                $this->tuChoi('phieu', 'Phiếu này đã được xử lý.');
            }
            if ($dongY) {
                $this->kiemKet($ca, $can->loai, (int) $can->so_tien);
            }

            DB::table('phieu_thu_chi')->where('id', $can->id)->update([
                'trang_thai' => $dongY ? 'da_duyet' : 'tu_choi',
                'nguoi_duyet_id' => $nguoi->id,
                'duyet_luc' => now(),
                'updated_at' => now(),
            ]);
            $this->nhatKy($nguoi, $dongY ? 'duyet_phieu_thu_chi' : 'tu_choi_phieu_thu_chi', $dongY ? 'Duyệt phiếu thu chi' : 'Từ chối phiếu thu chi', ['phieu' => $can->id, 'so_tien' => (int) $can->so_tien]);
        }, 5);
    }

    /** Ca phai dang mo, va khoan ra khong qua tien dang co trong ket. Goi sau khi da khoa dong ca. */
    private function kiemKet(CaLam $ca, string $loai, int $soTien): void
    {
        if ($ca->dong_luc !== null) {
            $this->tuChoi('ca', 'Ca này đã đóng. Phiếu chỉ ghi vào ca đang mở.');
        }
        if ($loai !== 'thu' && $soTien > ($co = $this->ca->duKien($ca))) {
            $this->tuChoi('so_tien', 'Trong két chỉ còn '.TienIch::tien($co, OrgUnit::tienTeCua($ca->don_vi_id)).'.');
        }
    }

    /** @param  array<string, mixed>  $chiTiet */
    private function nhatKy(User $nguoi, string $suKien, string $moTa, array $chiTiet): void
    {
        activity()->causedBy($nguoi)->event($suKien)->withProperties($chiTiet)->log($moTa);
    }

    /** Goi sau giao dich: gui loi khong duoc lam hong phieu da luu. */
    private function baoNguoiDuyet(OrgUnit $donVi, User $nguoiLap, string $loai, int $soTien, string $lyDo): void
    {
        rescue(fn () => NotificationFacade::sendNow($this->quyTac->nguoiNhanBao($donVi, [$nguoiLap->id]), Notification::make()
            ->title($loai.' chờ duyệt · '.TienIch::tien($soTien, OrgUnit::tienTeCua($donVi->id)))
            ->body($donVi->name.' · '.$lyDo)
            ->actions([Action::make('xem')->label('Mở sổ quỹ')->url(route('filament.admin.pages.so-quy', ['donVi' => $donVi->id]))->markAsRead()])
            ->toDatabase()));
    }

    private function tuChoi(string $o, string $thongBao): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
