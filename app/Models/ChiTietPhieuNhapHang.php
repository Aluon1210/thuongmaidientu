<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mot dong phieu nhap. Chi App\Actions\NhapHang ghi.
 *
 * @property int $id
 * @property int $phieu_nhap_hang_id
 * @property int $bien_the_id
 * @property int $so_luong
 * @property int $gia_nhap chua thue
 * @property string $thue_suat
 * @property-read PhieuNhapHang $phieu
 * @property-read BienThe $bienThe
 */
class ChiTietPhieuNhapHang extends Model
{
    public $timestamps = false;

    protected $table = 'chi_tiet_phieu_nhap_hang';

    protected function casts(): array
    {
        return ['so_luong' => 'integer', 'gia_nhap' => 'integer'];
    }

    protected static function booted(): void
    {
        $chan = fn (self $dong): ?bool => $dong->phieu->trang_thai === 'ban_nhap' ? null : false;
        static::saving($chan);
        static::deleting($chan);
    }

    /** @return BelongsTo<PhieuNhapHang, $this> */
    public function phieu(): BelongsTo
    {
        return $this->belongsTo(PhieuNhapHang::class, 'phieu_nhap_hang_id');
    }

    /** @return BelongsTo<BienThe, $this> */
    public function bienThe(): BelongsTo
    {
        return $this->belongsTo(BienThe::class, 'bien_the_id');
    }
}
