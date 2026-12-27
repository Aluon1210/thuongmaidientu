<?php

namespace App\Modules\NoiDung\Support;

use App\Modules\NoiDung\Models\BaiViet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Trang tinh cho trang web (the ND-04): gioi thieu, lien he, cac chinh sach. Moi truy van di qua hien().
 */
class TrangTinh
{
    /** Giay giu dem lien ket chan trang; trang hen gio tu hien cham nhat sau chung nay. */
    private const SONG_DEM = 60;

    /**
     * @throws ModelNotFoundException<BaiViet> khong co, hoac chua duoc hien (trang web tra 404).
     */
    public static function chiTiet(string $duongDan): BaiViet
    {
        return self::hien()->where('duong_dan', $duongDan)->firstOrFail();
    }

    /**
     * @throws ModelNotFoundException<BaiViet>
     */
    public static function tuDiaChiCu(string $duongDan): BaiViet
    {
        return self::hien()->whereIn('id', DB::table('duong_dan_bai_viet')->where('duong_dan', $duongDan)->select('bai_viet_id'))->firstOrFail();
    }

    /**
     * Lien ket o chan trang, theo thu tu tao bai. Luu mang tron vi bo dem khong nhan doi tuong.
     *
     * @return list<array{tieu_de: string, duong_dan: string}>
     */
    public static function chanTrang(): array
    {
        return Cache::remember(self::khoaDem(), self::SONG_DEM, fn (): array => array_values(self::hien()->orderBy('id')
            ->get(['tieu_de', 'duong_dan'])
            ->map(fn (BaiViet $bai): array => ['tieu_de' => $bai->tieu_de, 'duong_dan' => $bai->duong_dan])
            ->all()));
    }

    public static function xoaDem(): void
    {
        Cache::forget(self::khoaDem());
    }

    /**
     * @return Collection<int, BaiViet>
     */
    public static function choSoDo(): Collection
    {
        return self::hien()->get(['duong_dan', 'updated_at']);
    }

    private static function khoaDem(): string
    {
        return 'trang-tinh-chan-trang:'.DB::getDatabaseName();
    }

    /** @return Builder<BaiViet> */
    private static function hien(): Builder
    {
        return BaiViet::query()->dangHien()->where('loai', 'trang');
    }
}
