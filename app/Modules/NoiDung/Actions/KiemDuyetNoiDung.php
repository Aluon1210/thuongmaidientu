<?php

namespace App\Modules\NoiDung\Actions;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\DanhGia;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

/**
 * Duyet, tu choi, tra loi noi dung khach gui: mo hinh co cot trang_thai, tra_loi, tra_loi_luc (danh gia, sau nay
 * binh luan). Moi thao tac la mot cau cap nhat co dieu kien nen hai nguoi bam cung luc chi mot nguoi duoc.
 * $thay la trang thai nguoi bam dang thay; bo trong thi lay trang thai cua $noiDung. Da khac thi khong doi.
 */
class KiemDuyetNoiDung
{
    public function duyet(User $nguoi, Model $noiDung, ?string $thay = null): void
    {
        $this->doi($nguoi, $noiDung, 'duyet', $this->chi(['cho_duyet', 'tu_choi'], $thay ?? $noiDung->getAttribute('trang_thai')), ['trang_thai' => 'da_duyet']);
    }

    /** Ca viec bo duyet: dong van giu lai. */
    public function tuChoi(User $nguoi, Model $noiDung, ?string $thay = null): void
    {
        $this->doi($nguoi, $noiDung, 'tu_choi', $this->chi(['cho_duyet', 'da_duyet'], $thay ?? $noiDung->getAttribute('trang_thai')), ['trang_thai' => 'tu_choi']);
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function traLoi(User $nguoi, Model $noiDung, string $traLoi): void
    {
        $traLoi = trim($traLoi);
        if ($traLoi === '' || mb_strlen($traLoi) > 1000) {
            throw ValidationException::withMessages(['tra_loi' => 'Nhập câu trả lời, tối đa 1000 ký tự.']);
        }

        $this->doi($nguoi, $noiDung, 'tra_loi', ['da_duyet'], ['tra_loi' => $traLoi, 'tra_loi_luc' => now()], chuaTraLoi: true);
    }

    /**
     * @param  list<string>  $duoc
     * @return list<string> trang thai nguoi bam thay, neu thao tac nay cho phep
     */
    private function chi(array $duoc, string $thay): array
    {
        return array_values(array_intersect($duoc, [$thay]));
    }

    private function daXuLy(Model $noiDung): string
    {
        $ten = Activity::query()->whereMorphedTo('subject', $noiDung)->whereIn('event', ['duyet', 'tu_choi'])
            ->latest('id')->first()?->causer?->getAttribute('name');

        return ($noiDung instanceof DanhGia ? 'Đánh giá' : 'Bình luận').' này đã được '.($ten ?? 'người khác').' xử lý trước đó. Tải lại để xem trạng thái mới.';
    }

    /**
     * @param  list<string>  $tu
     * @param  array<string, mixed>  $ghi
     */
    private function doi(User $nguoi, Model $noiDung, string $suKien, array $tu, array $ghi, bool $chuaTraLoi = false): void
    {
        Gate::forUser($nguoi)->authorize('update', $noiDung);

        DB::transaction(function () use ($nguoi, $noiDung, $suKien, $tu, $ghi, $chuaTraLoi): void {
            $doiDuoc = $noiDung->newQuery()->whereKey($noiDung->getKey())->whereIn('trang_thai', $tu)
                ->when($chuaTraLoi, fn ($q) => $q->whereNull('tra_loi'))
                ->update($ghi);

            if ($doiDuoc === 0) {
                $cau = match (true) {
                    ! $chuaTraLoi => $this->daXuLy($noiDung),
                    $noiDung->newQuery()->whereKey($noiDung->getKey())->whereNotNull('tra_loi')->exists() => 'Nội dung này đã được trả lời.',
                    default => 'Chỉ trả lời nội dung đã duyệt.',
                };
                throw ValidationException::withMessages([$chuaTraLoi ? 'tra_loi' : 'trang_thai' => $cau]);
            }

            unset($ghi['tra_loi_luc']);
            activity()->performedOn($noiDung)->causedBy($nguoi)->event($suKien)->withProperties(['attributes' => $ghi])
                ->log(['duyet' => 'Duyệt', 'tu_choi' => 'Từ chối', 'tra_loi' => 'Trả lời'][$suKien]);

            // Diem trung binh tinh luc doc; trang danh sach dang dem thi dem lai.
            DanhMucWeb::xoaDem();
        });

        $noiDung->refresh();
    }
}
