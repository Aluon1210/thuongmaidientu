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
 * Phieu kiem ke, ke ca phieu ton dau ky (loai). Chi App\Actions ghi: khong khai bao fillable.
 *
 * @property int $id
 * @property int $don_vi_id
 * @property string $loai kiem_ke, ton_dau_ky
 * @property string $trang_thai ban_nhap, cho_duyet, hoan_thanh, da_huy
 * @property string|null $ghi_chu
 * @property int $nguoi_tao_id
 * @property int|null $nguoi_sua_id nguoi ghi so dem cuoi
 * @property list<int>|null $nguoi_dem moi nguoi tung ghi so dem
 * @property int|null $nguoi_duyet_id nguoi duyet hoac tu choi
 * @property Carbon|null $duyet_luc
 * @property string|null $ly_do_tu_choi
 * @property Carbon|null $hoan_thanh_luc
 * @property-read OrgUnit $donVi
 */
class PhieuKiemKe extends Model
{
    public const TRANG_THAI = ['ban_nhap' => 'Đang đếm', 'cho_duyet' => 'Chờ duyệt', 'hoan_thanh' => 'Hoàn thành', 'da_huy' => 'Đã hủy'];

    public const LOAI = ['kiem_ke' => 'Kiểm kê', 'ton_dau_ky' => 'Tồn đầu kỳ'];

    /** @var list<string> mat hang thieu cho don truc tuyen, KiemKe::duyet gan; khong luu */
    public array $canhBao = [];

    protected $table = 'phieu_kiem_ke';

    protected function casts(): array
    {
        return ['nguoi_dem' => 'array', 'duyet_luc' => 'datetime', 'hoan_thanh_luc' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::updating(fn (self $phieu): ?bool => $phieu->getOriginal('trang_thai') === 'hoan_thanh' ? false : null);
        static::deleting(fn (): bool => false);
    }

    /**
     * Chi phieu cua don vi trong pham vi dang lam viec.
     *
     * @param  Builder<PhieuKiemKe>  $query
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

    /** @return HasMany<ChiTietPhieuKiemKe, $this> */
    public function chiTiet(): HasMany
    {
        return $this->hasMany(ChiTietPhieuKiemKe::class, 'phieu_kiem_ke_id')->orderBy('id');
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
