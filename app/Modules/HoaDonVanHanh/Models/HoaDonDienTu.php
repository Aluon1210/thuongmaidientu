<?php

namespace App\Modules\HoaDonVanHanh\Models;

use App\Modules\DonTrucTuyen\Models\DonHang;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hoa don dien tu cua mot don ban (the HD-02).
 *
 * @property int $id
 * @property int $don_hang_id
 * @property string $trang_thai cho_gui, da_gui, loi
 * @property string|null $ten_nguoi_mua
 * @property string|null $ma_so_thue
 * @property string|null $dia_chi_nguoi_mua
 * @property string|null $email_nguoi_mua
 * @property string|null $so_hoa_don
 * @property string|null $ma_tra_cuu
 * @property string|null $loi
 * @property int $so_lan_gui
 * @property CarbonInterface|null $gui_luc
 * @property CarbonInterface $created_at
 * @property-read DonHang $donHang
 */
class HoaDonDienTu extends Model
{
    protected $table = 'hoa_don_dien_tu';

    protected $fillable = ['don_hang_id'];

    protected $attributes = ['trang_thai' => 'cho_gui', 'so_lan_gui' => 0];

    protected function casts(): array
    {
        return ['gui_luc' => 'datetime', 'so_lan_gui' => 'integer'];
    }

    /** @return BelongsTo<DonHang, $this> */
    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }
}
