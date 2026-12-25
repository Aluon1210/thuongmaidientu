<?php

namespace App\Modules\DonTrucTuyen\Actions;

use App\Actions\GhiKho;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Phan ton kho va bao hanh cua mot don, dung chung cho quay va trang web (the NM-08).
 * Khong kiem quyen, khong mo giao dich: noi goi phai lam ca hai.
 */
class KhoCuaDon
{
    private const GIO = 'Asia/Ho_Chi_Minh';

    public function __construct(private GhiKho $kho) {}

    /** Kiem du hang roi tru ton, ghi so kho va gia von luc giao vao dong don. */
    public function truTon(DonHang $don, User $nguoi): void
    {
        $can = $this->soLuongCanDung($don);
        $ton = $this->kho->khoa($don->don_vi_id, $can->keys());

        $thieu = [];
        foreach ($can as $bienThe => $soLuong) {
            $con = (int) ($ton->get($bienThe)->so_luong ?? 0);
            if ($con < $soLuong) {
                $thieu[] = $don->chiTiet->firstWhere('bien_the_id', $bienThe)?->ten_hang." (cần {$soLuong}, còn {$con})";
            }
        }
        if ($thieu !== []) {
            $this->tuChoi('Không đủ hàng trong kho: '.implode('; ', $thieu).'.');
        }

        $dong = $can->map(fn (int $soLuong): array => ['so_luong' => -$soLuong])->all();

        foreach ($this->kho->ghi($don->don_vi_id, $dong, 'don_hang', $don->id, $nguoi) as $bienThe => $giaVon) {
            ChiTietDonHang::query()->where(['don_hang_id' => $don->id, 'bien_the_id' => $bienThe])->update(['gia_von' => $giaVon]);
        }
    }

    /** Cong lai ton theo gia von da xuat. Don huy co dong duong, don tra co dong am. */
    public function nhapLai(DonHang $don, User $nguoi): void
    {
        $dong = $this->soLuongCanDung($don)->map(fn (int $soLuong, int $bienThe): array => [
            'so_luong' => abs($soLuong),
            'gia_von' => (int) $don->chiTiet->firstWhere('bien_the_id', $bienThe)?->gia_von,
        ])->all();

        $this->kho->ghi($don->don_vi_id, $dong, 'don_hang', $don->id, $nguoi);
    }

    public function ghiBaoHanh(DonHang $don): void
    {
        $ngay = now(self::GIO)->startOfDay();

        foreach ($don->chiTiet->loadMissing('bienThe.sanPham') as $dong) {
            if ($dong->soThangBaoHanh() === 0) {
                continue;
            }
            if ($don->khach_hang_id === null) {
                $this->tuChoi('Đơn có hàng bảo hành phải gắn số điện thoại khách.');
            }
            // addMonthsNoOverflow: 31/01 cong 1 thang ra cuoi thang 2.
            $dong->forceFill(['bao_hanh_den' => $ngay->addMonthsNoOverflow($dong->soThangBaoHanh())->toDateString()])->save();
        }
    }

    /**
     * Hang bao hanh nam nhieu dong nen cong theo bien the.
     *
     * @return Collection<int, int>
     */
    public function soLuongCanDung(DonHang $don): Collection
    {
        return $don->chiTiet->groupBy('bien_the_id')
            ->map(fn (Collection $dong): int => (int) $dong->sum('so_luong'));
    }

    private function tuChoi(string $thongBao): never
    {
        throw ValidationException::withMessages(['don' => $thongBao]);
    }
}
