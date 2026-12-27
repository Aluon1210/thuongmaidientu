<?php

namespace App\Modules\BaoCao\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Chi de doc (BC-09, BC-10). Ghi bang nay la viec cua Actions\TinhHoaHong.
 *
 * @property int $nguoi_ban_id
 * @property int $don_vi_id
 */
class HoaHong extends Model
{
    protected $table = 'hoa_hong';
}
