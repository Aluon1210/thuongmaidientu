<?php

namespace App\Modules\DonTrucTuyen\Actions;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\DonTrucTuyen\Support\QuaNamMoi;
use App\Modules\DonTrucTuyen\Support\TongKetNam;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mo mot hop qua (OpenSpec tong-ket-nam-2026): boc ngau nhien mot mon va giu lai. Khach chi gui so hop, khong gui ma hang.
 * Hop da mo thi tra lai mon cu.
 */
class MoQuaNamMoi
{
    public function handle(User $khach, int $hop): void
    {
        if ($hop < 1 || $hop > QuaNamMoi::SO_HOP || ! QuaNamMoi::hien()) {
            $this->tuChoi('Không mở được hộp quà này.');
        }

        // Hai yeu cau cung luc: yeu cau sau doi roi thay dong da ghi.
        Cache::lock('qua-nam-moi:'.$khach->id, 10)->block(5, function () use ($khach, $hop): void {
            if (QuaNamMoi::cua($khach)->where('so_hop', $hop)->exists()) {
                return;
            }
            $caiDat = app(BusinessSettings::class);
            if (! $caiDat->qua_nam_moi) {
                $this->tuChoi('Không mở được hộp quà này.');
            }
            if (! QuaNamMoi::duDieuKien($khach)) {
                $this->tuChoi('Quà dành cho khách đã có đơn hoàn thành trước năm 2027.');
            }

            $cuaHang = QuaNamMoi::cuaHangGiao();
            $mon = DanhMucWeb::bienTheDangBan()
                ->whereBetween('gia_ban_theo_nuoc.gia_ban', [$caiDat->qua_nam_moi_gia_tu, $caiDat->qua_nam_moi_gia_den])
                // Ba hop la ba san pham khac nhau.
                ->whereNotIn('san_pham.id', DB::table('bien_the')->whereIn('id', QuaNamMoi::cua($khach)->select('bien_the_id'))->select('san_pham_id'))
                ->whereIn('bien_the.id', GiuHang::conHang(DB::table('ton_kho'), $cuaHang)->whereIn('ton_kho.don_vi_id', $cuaHang)->select('ton_kho.bien_the_id'))
                ->inRandomOrder()
                ->first();
            if ($mon === null) {
                $this->tuChoi('Chưa còn món quà phù hợp ở nơi giao này. Đổi nơi giao hoặc quay lại sau, lượt mở của bạn vẫn còn.');
            }

            $luc = now();
            DB::table('qua_nam_moi')->insert(['nam' => TongKetNam::nam(), 'tai_khoan_id' => $khach->id, 'so_hop' => $hop,
                'bien_the_id' => $mon->id, 'created_at' => $luc, 'updated_at' => $luc]);
        });
    }

    private function tuChoi(string $cau): never
    {
        throw ValidationException::withMessages(['qua' => $cau]);
    }
}
