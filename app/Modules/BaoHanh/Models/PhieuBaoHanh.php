<?php

namespace App\Modules\BaoHanh\Models;

use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $don_vi_id
 * @property int $chi_tiet_don_hang_id
 * @property int|null $nguoi_phu_trach_id
 * @property string $trang_thai
 * @property string $ten_hang
 * @property-read OrgUnit $donVi
 */
class PhieuBaoHanh extends Model
{
    public const TRANG_THAI = ['tiep_nhan' => 'Tiếp nhận', 'dang_xu_ly' => 'Đang xử lý', 'cho_tra' => 'Chờ trả', 'da_tra' => 'Đã trả'];

    protected $table = 'phieu_bao_hanh';

    protected function casts(): array
    {
        return ['bao_hanh_den' => 'date', 'ngay_hen_tra' => 'date', 'tiep_nhan_luc' => 'datetime',
            'bat_dau_xu_ly_luc' => 'datetime', 'san_sang_tra_luc' => 'datetime', 'tra_luc' => 'datetime'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiPhuTrach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_phu_trach_id');
    }

    /** @return BelongsTo<ChiTietDonHang, $this> */
    public function dongGoc(): BelongsTo
    {
        return $this->belongsTo(ChiTietDonHang::class, 'chi_tiet_don_hang_id');
    }

    public function ma(): string
    {
        return 'BH'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /** @param Builder<PhieuBaoHanh> $query */
    public function scopeThayDuoc(Builder $query, User $user): void
    {
        $query->whereIn('don_vi_id', OrgUnit::queryVisibleTo($user)->select('id'));
        if (! $user->is_active || ! $user->can('ViewAny:PhieuBaoHanh')) {
            $query->whereRaw('1 = 0');
        }
        if ($user->activeRole()?->name === 'Kỹ thuật viên') {
            $query->where('nguoi_phu_trach_id', $user->id);
        }
    }

    protected static function booted(): void
    {
        static::deleting(fn (): bool => false);
    }
}
