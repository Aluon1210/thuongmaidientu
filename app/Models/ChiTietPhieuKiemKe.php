<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mot mat hang tren phieu kiem ke. so_luong_dem trong la chua dem (khac dem duoc 0).
 *
 * @property int $id
 * @property int $phieu_kiem_ke_id
 * @property int $bien_the_id
 * @property int $so_luong_he_thong luc bat dau dem
 * @property int|null $so_luong_dem
 * @property int|null $so_luong_he_thong_luc_dem
 * @property-read BienThe $bienThe
 */
class ChiTietPhieuKiemKe extends Model
{
    public $timestamps = false;

    protected $table = 'chi_tiet_phieu_kiem_ke';

    protected function casts(): array
    {
        return ['so_luong_he_thong' => 'integer', 'so_luong_dem' => 'integer', 'so_luong_he_thong_luc_dem' => 'integer'];
    }

    /**
     * Dong da dem va lech so he thong luc dem.
     *
     * @param  Builder<ChiTietPhieuKiemKe>  $query
     */
    #[Scope]
    protected function lech(Builder $query): void
    {
        $query->whereNotNull('so_luong_dem')->whereColumn('so_luong_dem', '<>', 'so_luong_he_thong_luc_dem');
    }

    public function chenhLech(): ?int
    {
        return $this->so_luong_dem === null ? null : $this->so_luong_dem - (int) $this->so_luong_he_thong_luc_dem;
    }

    /** @return BelongsTo<BienThe, $this> */
    public function bienThe(): BelongsTo
    {
        return $this->belongsTo(BienThe::class, 'bien_the_id');
    }
}
