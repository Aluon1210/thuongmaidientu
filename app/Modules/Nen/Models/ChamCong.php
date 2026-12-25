<?php

namespace App\Modules\Nen\Models;

use App\Models\OrgUnit;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mot luot vao lam, tan lam; ra_luc trong = chua tan. Ghi qua App\Modules\Nen\Actions\ChamCong.
 *
 * @property int $id
 * @property int $nhan_vien_id
 * @property int $don_vi_id
 * @property CarbonInterface $vao_luc
 * @property CarbonInterface|null $ra_luc
 * @property string|null $ip_vao
 * @property string|null $ip_ra
 * @property-read OrgUnit $donVi
 * @property-read User $nhanVien
 */
#[Fillable(['nhan_vien_id', 'don_vi_id', 'vao_luc', 'ra_luc', 'ip_vao', 'ip_ra'])]
class ChamCong extends Model
{
    protected $table = 'cham_cong';

    protected function casts(): array
    {
        return ['nhan_vien_id' => 'integer', 'don_vi_id' => 'integer', 'vao_luc' => 'datetime', 'ra_luc' => 'datetime'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nhanVien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nhan_vien_id');
    }

    /** So phut lam; luot chua tan la null. Bo giay o hai dau de khop voi gio, phut dang hien. */
    public function soPhut(): ?int
    {
        return $this->ra_luc === null ? null : (int) $this->vao_luc->copy()->startOfMinute()->diffInMinutes($this->ra_luc->copy()->startOfMinute());
    }

    /**
     * Cong cua nguoi co phan cong trong pham vi dang lam viec. Chu thay ca nguoi da nghi.
     *
     * @param  Builder<ChamCong>  $query
     */
    public function scopeTrongPhamVi(Builder $query, User $nguoi): void
    {
        if (! $nguoi->isOwner()) {
            $query->whereIn('nhan_vien_id', User::query()->staffVisibleTo($nguoi)->select('id'));
        }
    }
}
