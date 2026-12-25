<?php

namespace App\Modules\Nen\Actions;

use App\Modules\Nen\Models\ChamCong as Luot;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\BangCong;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Cham cong: vao lam, tan lam, quan ly sua gio. Tach khoi ca lam cua thu ngan (CaLamViec).
 * Moi nguoi mot luot chua tan; bang khong co rang buoc nen moi ham khoa dong users truoc,
 * roi doc luot bang cau doc co khoa (cau doc thuong co the thay du lieu cu tren MariaDB).
 */
class ChamCong
{
    public const QUYEN = 'ChamCong:Sua';

    /** @throws ValidationException */
    public function vao(User $nguoi, ?string $ip): Luot
    {
        return DB::transaction(function () use ($nguoi, $ip): Luot {
            $conLam = $this->khoaNguoi($nguoi->id);
            $donVi = $nguoi->activeUnit();

            if (! $conLam || $donVi === null || ! $donVi->is_active) {
                $this->tuChoi('cham_cong', 'Bạn không có phân công ở nơi đang hoạt động nên không chấm công được.');
            }
            if ($dangMo = $this->dangMoCoKhoa($nguoi->id)) {
                $this->tuChoi('cham_cong', "Bạn đang làm ở {$dangMo->donVi->name} từ ".BangCong::luc($dangMo->vao_luc, 'H:i d/m').'. Bấm "Tan làm" trước.');
            }

            return Luot::query()->create(['nhan_vien_id' => $nguoi->id, 'don_vi_id' => $donVi->id, 'vao_luc' => now(), 'ip_vao' => $ip]);
        }, 5);
    }

    /** @throws ValidationException */
    public function ra(User $nguoi, ?string $ip): Luot
    {
        return DB::transaction(function () use ($nguoi, $ip): Luot {
            $this->khoaNguoi($nguoi->id);
            $luot = $this->dangMoCoKhoa($nguoi->id);

            if ($luot === null) {
                $this->tuChoi('cham_cong', 'Bạn chưa vào làm. Bấm "Vào làm" trước.');
            }
            $luot->update(['ra_luc' => now(), 'ip_ra' => $ip]);

            return $luot;
        }, 5);
    }

    public function dangMo(User $nguoi): ?Luot
    {
        return Luot::query()->where('nhan_vien_id', $nguoi->id)->whereNull('ra_luc')->first();
    }

    /**
     * Quan ly sua gio cua nhan vien trong pham vi. $ra trong chi khi luot van chua tan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function sua(User $quanLy, int $luot, CarbonInterface $vao, ?CarbonInterface $ra, string $lyDo): Luot
    {
        $banDau = Luot::query()->findOrFail($luot);
        Gate::forUser($quanLy)->authorize('update', $banDau);
        if ($banDau->nhan_vien_id === $quanLy->id) {
            throw new AuthorizationException('Bạn không tự sửa giờ của mình được.');
        }

        $lyDo = trim($lyDo);
        if (mb_strlen($lyDo) < 3 || mb_strlen($lyDo) > 255) {
            $this->tuChoi('ly_do', 'Nhập lý do sửa giờ, từ 3 đến 255 ký tự.');
        }

        return DB::transaction(function () use ($quanLy, $banDau, $vao, $ra, $lyDo): Luot {
            $this->khoaNguoi($banDau->nhan_vien_id);
            $luot = Luot::query()->lockForUpdate()->findOrFail($banDau->id);

            // O nhap chi toi phut: phut khong doi thi giu nguyen giay, khong thi hai luot sat nhau bi bao chong gio.
            $vao = $vao->isSameMinute($luot->vao_luc) ? $luot->vao_luc : $vao;
            $ra = $ra !== null && $luot->ra_luc !== null && $ra->isSameMinute($luot->ra_luc) ? $luot->ra_luc : $ra;

            if ($vao->isFuture()) {
                $this->tuChoi('vao_luc', 'Giờ vào không được ở tương lai.');
            }
            if ($ra === null && $luot->ra_luc !== null) {
                $this->tuChoi('ra_luc', 'Nhập giờ về.');
            }
            if ($ra !== null && $ra->lte($vao)) {
                $this->tuChoi('ra_luc', 'Giờ về phải sau giờ vào.');
            }
            if ($ra?->isFuture()) {
                $this->tuChoi('ra_luc', 'Giờ về không được ở tương lai.');
            }

            $chong = Luot::query()->where('nhan_vien_id', $luot->nhan_vien_id)->whereKeyNot($luot->id)
                ->where(fn ($q) => $q->whereNull('ra_luc')->orWhere('ra_luc', '>', $vao))
                ->when($ra !== null, fn ($q) => $q->where('vao_luc', '<', $ra))
                ->lockForUpdate()->first();
            if ($chong !== null) {
                $den = $chong->ra_luc === null ? 'chưa tan' : 'đến '.BangCong::luc($chong->ra_luc, 'H:i d/m');
                $this->tuChoi('vao_luc', 'Trùng giờ với lượt khác: từ '.BangCong::luc($chong->vao_luc, 'H:i d/m').' '.$den.'.');
            }

            $cu = $luot->only(['vao_luc', 'ra_luc']);
            $luot->update(['vao_luc' => $vao, 'ra_luc' => $ra]);
            activity()->performedOn($luot)->causedBy($quanLy)->event('sua_gio')
                ->withProperties(['old' => $cu, 'attributes' => $luot->only(['vao_luc', 'ra_luc']), 'ly_do' => $lyDo])
                ->log('Sửa giờ chấm công');

            return $luot;
        }, 5);
    }

    /** Khoa dong nhan vien; tra ve tai khoan con hoat dong khong. */
    private function khoaNguoi(int $id): bool
    {
        return (bool) DB::table('users')->where('id', $id)->lockForUpdate()->value('is_active');
    }

    private function dangMoCoKhoa(int $nhanVien): ?Luot
    {
        return Luot::query()->where('nhan_vien_id', $nhanVien)->whereNull('ra_luc')->lockForUpdate()->first();
    }

    private function tuChoi(string $khoa, string $thongBao): never
    {
        throw ValidationException::withMessages([$khoa => $thongBao]);
    }
}
