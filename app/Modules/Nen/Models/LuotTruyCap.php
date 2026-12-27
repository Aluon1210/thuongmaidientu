<?php

namespace App\Modules\Nen\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * Mot yeu cau toi Laravel. Ghi boi lop GiamSatTruyCap, giu 7 ngay.
 *
 * @property int $id
 * @property CarbonInterface $thoi_diem
 * @property string $dia_chi_ip
 * @property string $phuong_thuc
 * @property string $mau_duong_dan
 * @property int $ma_phan_hoi
 * @property int $thoi_gian_ms
 * @property bool $bi_chan
 */
#[Fillable(['thoi_diem', 'dia_chi_ip', 'phuong_thuc', 'mau_duong_dan', 'ma_phan_hoi', 'thoi_gian_ms', 'bi_chan'])]
class LuotTruyCap extends Model
{
    use MassPrunable;

    public const GIU_NGAY = 7;

    protected $table = 'luot_truy_cap';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['thoi_diem' => 'datetime', 'ma_phan_hoi' => 'integer', 'thoi_gian_ms' => 'integer', 'bi_chan' => 'boolean'];
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::query()->where('thoi_diem', '<', now()->subDays(self::GIU_NGAY));
    }
}
