<?php

namespace App\Modules\ThanhToan\Models;

use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mot khoan tien da ve tai khoan cong ty (the QUAY-16). Ghi qua DoiChieuTienVe.
 *
 * @property int $so_tien
 * @property string $noi_dung
 * @property string $ma_giao_dich
 * @property Carbon $nhan_luc
 * @property string $nguon bam_tay, ngan_hang
 * @property string|null $ma_tham_chieu
 * @property int|null $don_hang_id
 * @property string|null $doi_chieu khop, khong_thay
 * @property Carbon|null $doi_chieu_luc
 * @property string|null $ghi_chu_doi_chieu
 */
class TienVe extends Model
{
    protected $table = 'tien_ve';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['so_tien' => 'integer', 'nhan_luc' => 'datetime', 'xu_ly_luc' => 'datetime', 'doi_chieu_luc' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiNhap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_nhap_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiDoiChieu(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_doi_chieu_id');
    }
}
