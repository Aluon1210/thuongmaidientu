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
            // Chu co moi quyen nen phai loai truoc bang isOwner(); ke toan khong xu ly don nen thay du.
            if ($nguoi->isOwner() || ! $nguoi->can('XuLy:DonHang')) {
                return self::DAY_DU;
            }

            // Quan ly khu vuc: chi so tien, so don, so sanh cua hang va hang can chuyen; bo chi tiet tung mat hang.
            return self::khuVuc($nguoi)
                ? ['doanh_thu', 'don_ban', 'don_cho', 'so_sanh_cua_hang', 'hang_sap_het']
                : array_values(array_diff(self::DAY_DU, ['theo_chuoi']));
        }

        // Nhan vien: khong co so tien, cong don theo viec duoc lam.
        return [
            ...($nguoi->can('ViewAny:DonHang') ? ['don_cho'] : []),
            ...($nguoi->can('ViewAny:BienDongKho') ? ['hang_sap_het'] : []),
        ];
    }

    /** Quan ly tu hai cua hang tro len (vung, chuoi, tinh) o noi dang lam. */
    private static function khuVuc(User $nguoi): bool
    {
        return OrgUnit::queryVisibleTo($nguoi)->where('type', 'store')->where('is_active', true)->count() >= 2;
    }

    /** Quan ly mot cua hang (co tien, khong so sanh chuoi hay cua hang) thay viec truoc, tien sau. */
    public static function viecTruoc(?User $nguoi): bool
    {
        return self::co($nguoi, 'doanh_thu') && ! self::co($nguoi, 'theo_chuoi') && ! self::co($nguoi, 'so_sanh_cua_hang');
    }

    public static function co(?User $nguoi, string $khoi): bool
    {
        return $nguoi !== null && in_array($khoi, self::khoi($nguoi), true);
    }
}
