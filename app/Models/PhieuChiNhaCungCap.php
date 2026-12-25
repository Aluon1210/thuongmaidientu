<?php

namespace App\Models;

use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Tien tra nha cung cap. Chi App\Actions\ChiNhaCungCap ghi: khong khai bao fillable. Khong sua; chi chu xoa duoc.
 * Khong lien quan toi ket hay ca lam (QD-05).
 *
 * @property int $id
 * @property int $nha_cung_cap_id
 * @property int $don_vi_id don vi goc
 * @property int $so_tien
 * @property string $hinh_thuc tien_mat, chuyen_khoan
 * @property Carbon $chi_luc
 * @property string|null $ghi_chu
 * @property int $nguoi_tao_id
 */
class PhieuChiNhaCungCap extends Model
{
    use LogsActivity;

    public const HINH_THUC = ['tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản'];

    protected $table = 'phieu_chi_nha_cung_cap';

    protected function casts(): array
    {
        return ['so_tien' => 'integer', 'chi_luc' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn (): bool => false);
    }

    /** @return BelongsTo<NhaCungCap, $this> */
    public function nhaCungCap(): BelongsTo
    {
        return $this->belongsTo(NhaCungCap::class, 'nha_cung_cap_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_tao_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nha_cung_cap_id', 'so_tien', 'hinh_thuc', 'chi_luc', 'ghi_chu', 'nguoi_tao_id']);
    }
}
