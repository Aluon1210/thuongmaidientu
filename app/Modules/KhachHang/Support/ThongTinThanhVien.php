<?php

namespace App\Modules\KhachHang\Support;

use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Diem va hang cua chinh nguoi dang nhap tren trang web (the KH-04). Khach luon lay theo tai_khoan_id, khong nhan ma khach
 * tu trinh duyet. Phep tinh nam o KhachHang::diem() va KhachHang::hang(). Doc loi thi bao loi, khong gia thanh 0.
 */
class ThongTinThanhVien
{
    public const LY_DO = [
        'tich_diem' => 'Tích điểm',
        'doi_diem' => 'Dùng điểm',
        'huy_don' => 'Hủy đơn',
        'tra_hang' => 'Trả hàng',
        'dieu_chinh' => 'Điều chỉnh',
    ];

    /** Bo loc lich su: ma => nhan. */
    public const LOAI = ['tat_ca' => 'Tất cả', 'cong' => 'Điểm cộng', 'tru' => 'Điểm trừ'];

    public const MOI_TRANG = 20;

    public static function khach(User $nguoi): ?KhachHang
    {
        return KhachHang::query()->where('tai_khoan_id', $nguoi->id)->first();
    }

    /**
     * @return array{loi: bool, diem: int|null, hang: array{ten: string, chiTieu: int, hangKe: string|null, conThieu: int}|null}
     */
    public static function tomTat(User $nguoi): array
    {
        try {
            $khach = self::khach($nguoi);

            return ['loi' => false, 'diem' => $khach?->diem(), 'hang' => $khach?->hang()];
        } catch (QueryException $e) {
            report($e);

            return ['loi' => true, 'diem' => null, 'hang' => null];
        }
    }

    /**
     * Lich su diem moi nhat truoc. Null la doc loi. Ma don chi kem khi nguoi nay mo duoc don do tren trang web.
     *
     * @return array{trang: Paginator<int, \stdClass>, don: list<int>}|null
     */
    public static function lichSu(User $nguoi, string $loai): ?array
    {
        try {
            $trang = DB::table('lich_su_diem')
                ->where('khach_hang_id', self::khach($nguoi)->id ?? 0) // chua lien ket: 0 de khong thanh IS NULL
                ->when($loai === 'cong', fn (Builder $q) => $q->where('so_diem', '>', 0))
                ->when($loai === 'tru', fn (Builder $q) => $q->where('so_diem', '<', 0))
                ->orderByDesc('created_at')->orderByDesc('id')
                ->simplePaginate(self::MOI_TRANG, ['don_hang_id', 'so_diem', 'ly_do', 'created_at']);
            $don = DonCuaKhach::truyVan($nguoi)->whereIn('don_hang.id', array_filter(array_column($trang->items(), 'don_hang_id')))->pluck('don_hang.id')->all();

            return ['trang' => $trang, 'don' => array_values($don)];
        } catch (QueryException $e) {
            report($e);

            return null;
        }
    }
}
