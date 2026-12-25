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
 * Phieu nhap hang tu nha cung cap. Chi App\Actions\NhapHang ghi: khong khai bao fillable.
 *
 * @property int $id
 * @property int $don_vi_id
 * @property int $nha_cung_cap_id
 * @property string $trang_thai ban_nhap, cho_duyet, hoan_thanh, da_huy
 * @property int $tong_tien gom ca thue
 * @property int $tien_thue
 * @property string|null $ghi_chu
 * @property int $nguoi_tao_id
 * @property int|null $nguoi_sua_id nguoi sua cuoi
 * @property int|null $nguoi_duyet_id nguoi duyet hoac tu choi
 * @property Carbon|null $duyet_luc
 * @property string|null $ly_do_tu_choi
 * @property Carbon|null $hoan_thanh_luc
 * @property-read OrgUnit $donVi
 * @property-read NhaCungCap $nhaCungCap
 */
class PhieuNhapHang extends Model
{
    public const TRANG_THAI = ['ban_nhap' => 'Bản nháp', 'cho_duyet' => 'Chờ duyệt', 'hoan_thanh' => 'Hoàn thành', 'da_huy' => 'Đã hủy'];

    protected $table = 'phieu_nhap_hang';

    protected function casts(): array
    {
        return ['tong_tien' => 'integer', 'tien_thue' => 'integer', 'duyet_luc' => 'datetime', 'hoan_thanh_luc' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::updating(fn (self $phieu): ?bool => $phieu->getOriginal('trang_thai') === 'hoan_thanh' ? false : null);
        static::deleting(fn (self $phieu): ?bool => $phieu->trang_thai === 'ban_nhap' ? null : false);
    }

    /**
     * Chi phieu cua don vi trong pham vi dang lam viec.
     *
     * @param  Builder<PhieuNhapHang>  $query
     */
    #[Scope]
    protected function trongPhamVi(Builder $query, User $user): void
    {
        $query->whereIn($this->qualifyColumn('don_vi_id'), OrgUnit::queryVisibleTo($user)->select('id'));
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<NhaCungCap, $this> */
    public function nhaCungCap(): BelongsTo
    {
        return $this->belongsTo(NhaCungCap::class, 'nha_cung_cap_id');
    }

    /** @return HasMany<ChiTietPhieuNhapHang, $this> */
    public function chiTiet(): HasMany
    {
        return $this->hasMany(ChiTietPhieuNhapHang::class, 'phieu_nhap_hang_id')->orderBy('id');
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
}
