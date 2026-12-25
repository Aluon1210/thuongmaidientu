<?php

namespace App\Modules\DonTrucTuyen\Models;

use App\Models\BienThe;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dong don hang: ten, gia, gia von, thue suat chup lai luc ban.
 *
 * @property int $id
 * @property int $don_hang_id
 * @property int $bien_the_id
 * @property string $ten_hang
 * @property int $so_luong
 * @property int $don_gia
 * @property int $gia_von
 * @property CarbonInterface|null $bao_hanh_den
 * @property string|null $so_seri
 * @property-read BienThe $bienThe
 */
class ChiTietDonHang extends Model
{
    public $timestamps = false;

    protected $table = 'chi_tiet_don_hang';

    protected function casts(): array
    {
        return ['so_luong' => 'integer', 'don_gia' => 'integer', 'gia_von' => 'integer', 'bao_hanh_den' => 'date'];
    }

    /** @return BelongsTo<BienThe, $this> */
    public function bienThe(): BelongsTo
    {
        return $this->belongsTo(BienThe::class, 'bien_the_id');
    }

    public function soThangBaoHanh(): int
    {
        return (int) $this->bienThe->sanPham?->getAttribute('so_thang_bao_hanh');
    }
}
