<?php

namespace App\Modules\NoiDung\Actions;

use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\BinhLuan;
use App\Modules\NoiDung\Support\NguoiGui;
use Illuminate\Validation\ValidationException;

/** Khach binh luan duoi tin tuc (the ND-07): luon cho duyet, mot nguoi gui duoc nhieu lan. */
class GuiBinhLuan
{
    /**
     * @param  array{noi_dung?: mixed, ho_ten?: mixed, email?: mixed}  $duLieu  ho_ten, email chi doc khi khach vang lai
     * @param  string  $bay  o bay an tren bieu mau; nguoi that de trong
     *
     * @throws ValidationException
     */
    public function handle(?User $khach, int $baiViet, array $duLieu, string $diaChiMang, string $bay = ''): void
    {
        // May dien vao o bay: tra loi nhu da nhan, khong luu.
        if ($bay !== '') {
            return;
        }

        $hopLe = NguoiGui::kiem($khach, $duLieu, ['noi_dung' => ['required', 'string', 'max:1000']], ['noi_dung' => 'nội dung'], 'binh_luan', $diaChiMang);

        // Trang tinh khong nhan binh luan.
        if (! BaiViet::query()->dangHien()->where('loai', 'bai_viet')->whereKey($baiViet)->exists()) {
            throw ValidationException::withMessages(['binh_luan' => 'Bài này không nhận bình luận.']);
        }

        BinhLuan::query()->forceCreate([
            'bai_viet_id' => $baiViet,
            'tai_khoan_id' => $khach?->id,
            'ho_ten' => $hopLe['ho_ten'],
            'email' => $hopLe['email'],
            'noi_dung' => $hopLe['noi_dung'],
            'trang_thai' => 'cho_duyet',
        ]);
    }
}
