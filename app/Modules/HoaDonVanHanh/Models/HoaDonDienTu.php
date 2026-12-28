<?php

namespace App\Modules\HoaDonVanHanh\Models;

use App\Modules\DonTrucTuyen\Models\DonHang;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hoa don dien tu: hoa don goc cua don ban (HD-02), dong dieu chinh khi tra, huy (HD-03).
 *
 * @property int $id
 * @property int $don_hang_id
 * @property string $loai goc, dieu_chinh, thay_the
 * @property int|null $hoa_don_goc_id
 * @property string $trang_thai cho_gui, da_gui, loi, bo
 * @property string|null $ky_hieu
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
 * @property-read HoaDonDienTu|null $hoaDonGoc
 */
class HoaDonDienTu extends Model
{
    protected $table = 'hoa_don_dien_tu';

    protected $fillable = ['don_hang_id', 'loai', 'hoa_don_goc_id'];

    protected $attributes = ['loai' => 'goc', 'trang_thai' => 'cho_gui', 'so_lan_gui' => 0];

    protected function casts(): array
    {
        return ['gui_luc' => 'datetime', 'so_lan_gui' => 'integer'];
    }

    /** @return BelongsTo<DonHang, $this> */
    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }

    /** @return BelongsTo<self, $this> */
    public function hoaDonGoc(): BelongsTo
    {
        return $this->belongsTo(self::class, 'hoa_don_goc_id');
    }
}
