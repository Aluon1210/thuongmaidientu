<?php

namespace App\Support;

use App\Models\BaiViet;
use App\Models\ChuyenMuc;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Tin tuc cho trang web (the ND-03): moi truy van di qua hien(), nen bai chua duoc hien khong lot ra.
 * Khong luu dem, de bai hen gio tu hien dung gio. Noi dung in ra bang noiDungHien(), khong in noi_dung.
 */
class TinTuc
{
    public const MOI_TRANG = 10;

    /** Cot cho danh sach: khong nap noi_dung (toi da 500 KB moi bai). */
    private const COT = ['id', 'tieu_de', 'duong_dan', 'anh_dai_dien_id', 'dang_luc'];

    /**
     * @return LengthAwarePaginator<int, BaiViet>
     */
    public static function danhSach(): LengthAwarePaginator
    {
        return self::hien()->paginate(self::MOI_TRANG, self::COT);
    }

    /**
     * Gom ca bai cua chuyen muc con, chau; bai thuoc nhieu chuyen muc trong nhanh chi hien mot lan.
     *
     * @return array{chuyen_muc: ChuyenMuc, bai: LengthAwarePaginator<int, BaiViet>}
     *
     * @throws ModelNotFoundException<ChuyenMuc> khong co duong dan nay (trang web tra 404).
     */
    public static function theoChuyenMuc(string $duongDan): array
    {
        $muc = ChuyenMuc::query()->where('duong_dan', $duongDan)->firstOrFail();
        // luaChon() bo nhanh nay thi con lai cac muc ngoai nhanh.
        $ngoaiNhanh = array_keys(ChuyenMuc::luaChon($muc->id));

        return [
            'chuyen_muc' => $muc,
            'bai' => self::hien()
                ->whereHas('chuyenMuc', fn (Builder $q) => $q->whereNotIn('chuyen_muc.id', $ngoaiNhanh))
                ->paginate(self::MOI_TRANG, self::COT),
        ];
    }

    /**
     * @throws ModelNotFoundException<BaiViet> khong co, hoac chua duoc hien (trang web tra 404).
     */
    public static function chiTiet(string $duongDan): BaiViet
    {
        return self::hien()->where('duong_dan', $duongDan)->firstOrFail();
    }

    /**
     * @return Collection<int, BaiViet>
     */
    public static function moiNhat(int $so = 3): Collection
    {
        return self::hien()->limit($so)->get(self::COT);
    }

    /** @return Builder<BaiViet> */
    private static function hien(): Builder
    {
        return BaiViet::query()->dangHien()->where('loai', 'bai_viet')
            ->with('anhDaiDien.media')->latest('dang_luc')->latest('id');
    }
}
