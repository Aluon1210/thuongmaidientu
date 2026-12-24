<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mot mat hang tren phieu chuyen kho.
 *
 * @property int $id
 * @property int $phieu_chuyen_kho_id
 * @property int $bien_the_id
 * @property int $so_luong
 * @property int $gia_von gia von noi gui, dien luc xuat
 * @property-read BienThe $bienThe
 */
class ChiTietPhieuChuyenKho extends Model
{
    public $timestamps = false;

    protected $table = 'chi_tiet_phieu_chuyen_kho';

    protected function casts(): array
    {
        return ['so_luong' => 'integer', 'gia_von' => 'integer'];
    }

    /** @return BelongsTo<BienThe, $this> */
    public function bienThe(): BelongsTo
    {
        return $this->belongsTo(BienThe::class, 'bien_the_id');
    }
}
