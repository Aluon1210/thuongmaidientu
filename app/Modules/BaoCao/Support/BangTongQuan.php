<?php

namespace App\Modules\BaoCao\Support;

use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;

/**
 * Ai duoc xem khoi nao tren bang tong quan, theo quyen cua phan cong dang dung (thiet ke: bc-11).
 */
final class BangTongQuan
{
    private const DAY_DU = ['doanh_thu', 'don_ban', 'don_cho', 'gia_tri_ton', 'theo_chuoi', 'ban_chay', 'hang_sap_het'];

    /** @return list<string> */
    public static function khoi(User $nguoi): array
    {
        // Nhac kiem ke (KHO-12): ai xem duoc phieu va co cua hang trong pham vi thi thay, o bang nao cung vay.
        $nhac = $nguoi->can('ViewAny:PhieuKiemKe')
            && OrgUnit::queryVisibleTo($nguoi)->where('type', 'store')->where('is_active', true)->exists();

        return [
            ...self::theoBang($nguoi),
            // Cung dieu kien voi trang PhieuChoDuyet, nen bam vao o khong bi tu choi.
            ...($nguoi->can(QuyTacDuyet::QUYEN) ? ['cho_duyet'] : []),
            ...($nhac ? ['chua_kiem_ke'] : []),
        ];
    }

    /** @return list<string> */
    private static function theoBang(User $nguoi): array
    {
        if ($nguoi->can(BaoCaoBanHang::QUYEN_TONG_QUAN)) {
            // So sanh giua cac chuoi khong danh cho quan ly. Chu co moi quyen nen phai loai truoc bang isOwner().
            return ! $nguoi->isOwner() && $nguoi->can('XuLy:DonHang')
                ? array_values(array_diff(self::DAY_DU, ['theo_chuoi']))
                : self::DAY_DU;
        }

        // Nhan vien: khong co so tien, cong don theo viec duoc lam.
        return [
            ...($nguoi->can('ViewAny:DonHang') ? ['don_cho'] : []),
            ...($nguoi->can('ViewAny:BienDongKho') ? ['hang_sap_het'] : []),
        ];
    }

    /** Nguoi xu ly viec hang ngay (quan ly: co tien, khong so sanh chuoi) thay viec truoc, tien sau. */
    public static function viecTruoc(?User $nguoi): bool
    {
        return self::co($nguoi, 'doanh_thu') && ! self::co($nguoi, 'theo_chuoi');
    }

    public static function co(?User $nguoi, string $khoi): bool
    {
        return $nguoi !== null && in_array($khoi, self::khoi($nguoi), true);
    }
}
