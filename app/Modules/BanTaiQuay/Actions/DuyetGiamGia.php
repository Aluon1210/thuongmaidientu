<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Validation\ValidationException;

/**
 * Giam gia vuot muc o quay phai duoc duyet truoc khi thu tien. Noi duy nhat doi trang thai yeu_cau_giam_gia
 * (tru YeuCauGiamGia::huyCua). Mot luot duyet chi dung cho dung gio, tien hang, so giam luc gui, mot lan.
 */
class DuyetGiamGia
{
    public function __construct(private CaLamViec $ca, private QuyTacDuyet $quyTac) {}

    /** Vuot muc va khong phai chu: chu ban thi khong cho ai. */
    public static function canDuyet(User $thuNgan, int $tienHang, int $tienGiam): bool
    {
        return BanTaiQuay::vuotNguong($tienHang, $tienGiam) && ! $thuNgan->isOwner();
    }

    /**
     * Gui yeu cau cho gio hien tai. Gui lai y nguyen khi dang cho thi tra yeu cau cu.
     *
     * @param  array<int, int>  $gio
     * @return int id yeu cau
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function gui(User $thuNgan, array $gio, mixed $giamGia, string $kieuGiam, string $lyDo): int
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 255) {
            $this->tuChoi('ly_do_giam_gia', 'Ghi lý do giảm, tối đa 255 ký tự.');
        }

        [$yeuCau, $moi] = DB::transaction(function () use ($thuNgan, $gio, $giamGia, $kieuGiam, $lyDo): array {
            // Khoa ca truoc: bam gui hai lan thi lan sau thay yeu cau cua lan truoc.
            $ca = $this->ca->caHomNay($thuNgan);
            $doc = HangTaiQuay::gio($thuNgan, $gio);
            if ($gio === [] || ! $doc['hop_le']) {
                $this->tuChoi('gio', 'Giỏ chưa hợp lệ. Xem lại giỏ rồi gửi.');
            }
            $giam = BanTaiQuay::tienGiam($doc['tong'], $giamGia, $kieuGiam);
            if ($giam === null || ! self::canDuyet($thuNgan, $doc['tong'], $giam)) {
                $this->tuChoi('giam_gia', 'Mức giảm này không cần duyệt hoặc không hợp lệ.');
            }

            $cu = $this->cuaGio($thuNgan->id, $ca->don_vi_id, $gio, $doc['tong'], $giam);
            if ($cu?->trang_thai === 'cho_duyet') {
                return [$cu, false];
            }
            YeuCauGiamGia::huyCua($thuNgan->id, $ca->don_vi_id);

            $yeuCau = YeuCauGiamGia::query()->create([
                'don_vi_id' => $ca->don_vi_id, 'nguoi_gui_id' => $thuNgan->id, 'gio' => $gio,
                'tien_hang' => $doc['tong'], 'tien_giam' => $giam, 'ly_do' => $lyDo, 'trang_thai' => 'cho_duyet',
            ]);
            $this->nhatKy($thuNgan, 'gui_duyet_giam_gia', 'Gửi duyệt giảm giá', $yeuCau);

            return [$yeuCau, true];
        }, 5);

        // Sau giao dich: gui chuong loi khong duoc lam mat yeu cau.
        if ($moi) {
            rescue(fn () => NotificationFacade::sendNow($this->quyTac->nguoiNhanBao($yeuCau->donVi, [$thuNgan->id]), Notification::make()
                ->title('Giảm giá chờ duyệt · '.TienIch::tien($yeuCau->tien_giam, OrgUnit::tienTeCua($yeuCau->don_vi_id)))
                ->body($yeuCau->donVi->name.' · '.$thuNgan->name.' · '.$lyDo)
                ->actions([Action::make('xem')->label('Mở trang duyệt')->url(route('filament.admin.pages.duyet-giam-gia'))->markAsRead()])
                ->toDatabase()));
        }

        return $yeuCau->id;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function duyet(User $nguoi, int $id, bool $dongY = true): void
    {
        // Cua hang va nguoi gui khong doi nen kiem quyen truoc giao dich.
        $can = YeuCauGiamGia::query()->find($id) ?? $this->tuChoi('yeu_cau', 'Không tìm thấy yêu cầu.');
        $this->quyTac->kiem($nguoi, OrgUnit::query()->findOrFail($can->don_vi_id), $can->nguoi_gui_id);

        DB::transaction(function () use ($nguoi, $id, $dongY): void {
            $khoa = YeuCauGiamGia::query()->lockForUpdate()->findOrFail($id);
            if ($khoa->trang_thai !== 'cho_duyet') {
                $this->tuChoi('yeu_cau', 'Yêu cầu này đã được xử lý hoặc thu ngân đã bỏ.');
            }
            $khoa->forceFill(['trang_thai' => $dongY ? 'da_duyet' : 'tu_choi', 'nguoi_duyet_id' => $nguoi->id, 'duyet_luc' => now()])->save();
            $this->nhatKy($nguoi, $dongY ? 'duyet_giam_gia' : 'tu_choi_giam_gia', $dongY ? 'Duyệt giảm giá' : 'Từ chối giảm giá', $khoa);
        }, 5);
    }

    /**
     * Yeu cau moi nhat (chua bo, chua dung) dung voi gio va so giam hien tai.
     *
     * @param  array<int, int>  $gio
     */
    public function cuaGio(int $nguoiGui, int $donVi, array $gio, int $tienHang, int $tienGiam, bool $khoa = false): ?YeuCauGiamGia
    {
        $moi = YeuCauGiamGia::query()->where(['nguoi_gui_id' => $nguoiGui, 'don_vi_id' => $donVi])
            ->whereIn('trang_thai', [...YeuCauGiamGia::CON_MO, 'tu_choi'])
            ->when($khoa, fn ($q) => $q->lockForUpdate())
            ->latest('id')->first();

        // So long: cot JSON khong giu thu tu khoa.
        return $moi !== null && $moi->gio == $gio && $moi->tien_hang === $tienHang && $moi->tien_giam === $tienGiam ? $moi : null;
    }

    private function nhatKy(User $nguoi, string $suKien, string $moTa, YeuCauGiamGia $y): void
    {
        activity()->causedBy($nguoi)->event($suKien)
            ->withProperties(['yeu_cau' => $y->id, 'tien_hang' => $y->tien_hang, 'tien_giam' => $y->tien_giam, 'ly_do' => $y->ly_do])
            ->log($moTa);
    }

    private function tuChoi(string $o, string $thongBao): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
