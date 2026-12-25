<?php

namespace App\Models;

use App\Modules\Nen\Models\OrgUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ton cua mot bien the tai mot don vi. Chi de doc: ton chi doi qua chung tu kho (App\Actions).
 *
 * @property int $id
 * @property int $don_vi_id
 * @property int $bien_the_id
 * @property int $so_luong
 * @property int $gia_von_binh_quan
 * @property int $ton_toi_thieu
 * @property-read OrgUnit $donVi
 * @property-read BienThe $bienThe
 */
class TonKho extends Model
{
    protected $table = 'ton_kho';

    protected function casts(): array
    {
        return ['so_luong' => 'integer', 'gia_von_binh_quan' => 'integer', 'ton_toi_thieu' => 'integer'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<BienThe, $this> */
    public function bienThe(): BelongsTo
    {
        return $this->belongsTo(BienThe::class, 'bien_the_id');
    }
}
