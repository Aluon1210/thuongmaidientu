<?php

namespace App\Models;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Phieu chuyen kho. Chi App\Actions\ChuyenKho ghi: khong khai bao fillable.
 *
 * @property int $id
 * @property int $tu_don_vi_id
 * @property int $den_don_vi_id
 * @property string $trang_thai ban_nhap, cho_duyet, dang_chuyen, da_nhan, da_huy
 * @property string|null $ghi_chu
 * @property int $nguoi_tao_id
 * @property int|null $nguoi_duyet_id nguoi duyet hoac tu choi
 * @property Carbon|null $duyet_luc
 * @property Carbon|null $xuat_luc
 * @property Carbon|null $nhan_luc
 * @property int|null $nguoi_nhan_id
 * @property-read OrgUnit $tuDonVi
 * @property-read OrgUnit $denDonVi
 */
class PhieuChuyenKho extends Model
{
    public const TRANG_THAI = ['ban_nhap' => 'Bản nháp', 'cho_duyet' => 'Chờ duyệt', 'dang_chuyen' => 'Đang chuyển', 'da_nhan' => 'Đã nhận', 'da_huy' => 'Đã hủy'];

    protected $table = 'phieu_chuyen_kho';

    protected function casts(): array
    {
        return ['duyet_luc' => 'datetime', 'xuat_luc' => 'datetime', 'nhan_luc' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::updating(fn (self $phieu): ?bool => $phieu->getOriginal('trang_thai') === 'da_nhan' ? false : null);
        static::deleting(fn (): bool => false);
    }

    /**
     * Phieu co noi gui hoac noi nhan trong pham vi dang lam viec.
     *
     * @param  Builder<PhieuChuyenKho>  $query
     */
    #[Scope]
    protected function trongPhamVi(Builder $query, User $user): void
    {
        $donVi = OrgUnit::queryVisibleTo($user)->select('id');
        $query->where(fn (Builder $q) => $q
            ->whereIn($this->qualifyColumn('tu_don_vi_id'), $donVi)
            ->orWhereIn($this->qualifyColumn('den_don_vi_id'), $donVi));
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function tuDonVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'tu_don_vi_id');
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function denDonVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'den_don_vi_id');
    }

    /** @return HasMany<ChiTietPhieuChuyenKho, $this> */
    public function chiTiet(): HasMany
    {
        return $this->hasMany(ChiTietPhieuChuyenKho::class, 'phieu_chuyen_kho_id')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_tao_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiDuyet(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_duyet_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiNhan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_nhan_id');
    }
}
