<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hoan tien mat cua don web da tra truoc: nguoi duyet dong y roi thu ngan moi dua tien (chu chot 28/12/2026).
 */
class HoanTienMat
{
    /** Viec cua nguoi duyet => [su kien nhat ky, mo ta]. */
    private const VIEC = [
        'duyet' => ['duyet_hoan_tien_mat', 'Duyệt hoàn tiền mặt'],
        'chuyen_khoan' => ['doi_hoan_chuyen_khoan', 'Đổi hoàn tiền mặt sang chuyển khoản'],
        'huy' => ['huy_hoan_tien_mat', 'Hủy khoản hoàn tiền mặt'],
    ];

    public function __construct(private CaLamViec $ca, private QuyTacDuyet $quyTac, private GhiThanhToan $thanhToan) {}

    /**
     * @param  string  $viec  duyet, chuyen_khoan hoac huy
     * @param  string  $lyDo  bat buoc khi huy
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function duyet(User $nguoi, int $khoan, string $viec = 'duyet', string $lyDo = ''): void
    {
        [$suKien, $moTa] = self::VIEC[$viec];
        // Don vi va nguoi lap cua don tra khong doi nen kiem quyen truoc khi ghi.
        $don = DonHang::query()->find((int) DB::table('thanh_toan')->where('id', $khoan)->value('don_hang_id'))
            ?? $this->tuChoi('Không tìm thấy khoản hoàn.');
        $this->quyTac->kiem($nguoi, $don->donVi, (int) $don->getAttribute('nguoi_tao_id'));
        $lyDo = trim($lyDo);
        if ($viec === 'huy' && ($lyDo === '' || mb_strlen($lyDo) > 255)) {
            $this->tuChoi('Ghi lý do hủy khoản, tối đa 255 ký tự.');
        }

        $duoc = match ($viec) {
            'duyet' => $this->thanhToan->duyetHoanMat($khoan, $nguoi->id),
            'huy' => $this->thanhToan->huyHoanMat($khoan, $nguoi->id),
            default => $this->thanhToan->hoanMatSangChuyenKhoan($khoan),
        };
        if (! $duoc) {
            $this->tuChoi('Khoản này đã được xử lý. Xem lại danh sách.');
        }
        activity()->causedBy($nguoi)->event($suKien)->withProperties(['khoan' => $khoan, 'don' => $don->id] + ($viec === 'huy' ? ['ly_do' => $lyDo] : []))->log($moTa);
    }

    /**
     * Dua tien mat cho khach: ghi chi vao ca hom nay cua nguoi bam, chi mot lan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function chi(User $thuNgan, int $khoan): void
    {
        DB::transaction(function () use ($thuNgan, $khoan): void {
            // Khoa ca truoc, nhu ban va tra: dong ca phai cho khoan nay ghi xong.
            $ca = $this->ca->caHomNay($thuNgan, 'đưa tiền hoàn');

            if (! $this->thanhToan->chiHoanMat($khoan, $ca->don_vi_id, $ca->id, $thuNgan->id)) {
                $this->tuChoi('Không đưa tiền được: khoản chưa duyệt, đã đưa, đã hủy, hoặc không phải của cửa hàng này.');
            }
        }, 5);
    }

    private function tuChoi(string $thongBao): never
    {
        throw ValidationException::withMessages(['khoan' => $thongBao]);
    }
}
