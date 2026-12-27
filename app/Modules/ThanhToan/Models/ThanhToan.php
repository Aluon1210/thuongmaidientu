<?php

namespace App\Modules\ThanhToan\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Mot dong thanh_toan; chi de doc o trang hoan tien. Ghi qua GhiThanhToan.
 *
 * @property int $don_hang_id
 * @property int $so_tien
 * @property string $trang_thai
 */
class ThanhToan extends Model
{
    protected $table = 'thanh_toan';
}
