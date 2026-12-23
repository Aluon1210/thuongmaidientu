<?php

namespace App\Support;

use App\Models\User;

/**
 * Ai duoc xem khoi nao tren bang tong quan, theo quyen cua phan cong dang dung (thiet ke: bc-11).
 */
final class BangTongQuan
{
    private const QUAN_LY = ['doanh_thu', 'don_cho', 'hang_sap_het'];

    private const CHU = ['doanh_thu', 'don_cho', 'theo_chuoi'];

    /** Ke toan giu nguyen bang cu: du moi khoi. */
    private const DAY_DU = ['doanh_thu', 'don_ban', 'don_cho', 'gia_tri_ton', 'theo_chuoi', 'ban_chay', 'hang_sap_het'];

    /** @return list<string> */
    public static function khoi(User $nguoi): array
    {
        // Chu co moi quyen nen khong phan biet duoc bang quyen.
        if ($nguoi->isOwner()) {
            return self::CHU;
        }

        if ($nguoi->can(BaoCaoBanHang::QUYEN_TONG_QUAN)) {
            return $nguoi->can('XuLy:DonHang') ? self::QUAN_LY : self::DAY_DU;
        }

        // Nhan vien: khong co so tien, cong don theo viec duoc lam.
        return [
            ...($nguoi->can('ViewAny:DonHang') ? ['don_cho'] : []),
            ...($nguoi->can('ViewAny:BienDongKho') ? ['hang_sap_het'] : []),
        ];
    }

    public static function co(?User $nguoi, string $khoi): bool
    {
        return $nguoi !== null && in_array($khoi, self::khoi($nguoi), true);
    }
}
