<?php

namespace App\Modules\NoiDung\Support;

use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\ChuyenMuc;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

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

    public static function tuDiaChiCu(string $duongDan): BaiViet
    {
        return self::hien()->whereIn('id', DB::table('duong_dan_bai_viet')->where('duong_dan', $duongDan)->select('bai_viet_id'))->firstOrFail();
    }

    /**
     * @return Collection<int, BaiViet>
     */
    public static function moiNhat(int $so = 3): Collection
    {
        return self::hien()->limit($so)->get(self::COT);
    }

    /**
     * Moi bai dang hien, chi cot can cho so do trang.
     *
     * @return Collection<int, BaiViet>
     */
    public static function choSoDo(): Collection
    {
        return self::hien()->without('anhDaiDien.media')->get(['duong_dan', 'updated_at']);
    }

    /**
     * Duong dan chuyen muc co bai dang hien, tinh ca bai cua chuyen muc con nhu theoChuyenMuc().
     *
     * @return list<string>
     */
    public static function chuyenMucCoBai(): array
    {
        $muc = ChuyenMuc::query()->get(['id', 'chuyen_muc_cha_id', 'duong_dan'])->keyBy('id');
        $coBai = ChuyenMuc::query()
            ->whereHas('baiViet', fn (Builder $q) => $q->whereIn('bai_viet.id', self::hien()->select('bai_viet.id')->reorder()))
            ->pluck('id');

        $ketQua = [];
        foreach ($coBai as $id) {
            // Di nguoc len goc; gap muc da ghi thi dung, nen du lieu vong tron cung khong lap mai.
            for (; $id !== null && isset($muc[$id]) && ! isset($ketQua[$id]); $id = $muc[$id]->chuyen_muc_cha_id) {
                $ketQua[$id] = $muc[$id]->duong_dan;
            }
        }

        return array_values($ketQua);
    }

    /** @return Builder<BaiViet> */
    private static function hien(): Builder
    {
        return BaiViet::query()->dangHien()->where('loai', 'bai_viet')
            ->with('anhDaiDien.media')->latest('dang_luc')->latest('id');
    }
}
