<?php

namespace App\Models;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mot dong so kho. Chi de doc: dong moi chi do App\Actions\GhiKho ghi.
 *
 * @property int $id
 * @property int $don_vi_id
 * @property int $bien_the_id
 * @property int $so_luong
 * @property int $gia_von
 * @property int $ton_sau
 * @property string $loai_chung_tu
 * @property int $chung_tu_id
 * @property int|null $nguoi_thuc_hien_id
 * @property-read OrgUnit $donVi
 * @property-read BienThe $bienThe
 * @property-read User|null $nguoiThucHien
 */
class BienDongKho extends Model
{
    protected $table = 'bien_dong_kho';

    protected function casts(): array
    {
        return ['so_luong' => 'integer', 'gia_von' => 'integer', 'ton_sau' => 'integer', 'chung_tu_id' => 'integer'];
    }

    /**
     * Chi cac dong cua don vi trong pham vi dang lam viec.
     *
     * @param  Builder<BienDongKho>  $query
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

    /** @return BelongsTo<BienThe, $this> */
    public function bienThe(): BelongsTo
    {
        return $this->belongsTo(BienThe::class, 'bien_the_id');
    }

    /**
     * Chung tu goc. chung_tu_id tro toi nhieu bang: chi dung quan he khop voi loai_chung_tu.
     *
     * @return BelongsTo<DonHang, $this>
     */
    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'chung_tu_id');
    }

    /** @return BelongsTo<PhieuNhapHang, $this> */
    public function phieuNhapHang(): BelongsTo
    {
        return $this->belongsTo(PhieuNhapHang::class, 'chung_tu_id');
    }

    /** @return BelongsTo<PhieuChuyenKho, $this> */
    public function phieuChuyenKho(): BelongsTo
    {
        return $this->belongsTo(PhieuChuyenKho::class, 'chung_tu_id');
    }

    /** @return BelongsTo<PhieuKiemKe, $this> */
    public function phieuKiemKe(): BelongsTo
    {
        return $this->belongsTo(PhieuKiemKe::class, 'chung_tu_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_thuc_hien_id');
    }
}
