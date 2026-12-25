<?php

namespace App\Modules\DonTrucTuyen\Models;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Don hang. Man hinh quan tri chi lam viec voi don truc tuyen; doi trang thai qua App\Modules\DonTrucTuyen\Actions\XuLyDonHang.
 *
 * @property int $id
 * @property string $kenh
 * @property string $trang_thai cho_xac_nhan, dang_giao, hoan_thanh, giao_that_bai, da_huy
 * @property int $don_vi_id
 * @property int|null $khach_hang_id
 * @property int|null $don_goc_id
 * @property int|null $nguoi_ban_id
 * @property int $tong_tien
 * @property int|null $nguoi_giao_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $bat_dau_giao_luc
 * @property CarbonInterface|null $hoan_thanh_luc
 * @property CarbonInterface|null $huy_luc
 * @property-read OrgUnit $donVi
 * @property-read Collection<int, ChiTietDonHang> $chiTiet
 */
class DonHang extends Model
{
    protected $table = 'don_hang';

    protected function casts(): array
    {
        return ['tong_tien' => 'integer', 'bat_dau_giao_luc' => 'datetime', 'hoan_thanh_luc' => 'datetime', 'huy_luc' => 'datetime'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiGiao(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_giao_id');
    }

    /** @return HasMany<ChiTietDonHang, $this> */
    public function chiTiet(): HasMany
    {
        return $this->hasMany(ChiTietDonHang::class, 'don_hang_id')->orderBy('id');
    }

    /**
     * Don truc tuyen cua cac don vi nguoi xem duoc thay.
     *
     * @param  Builder<DonHang>  $query
     */
    public function scopeTrucTuyenThayDuoc(Builder $query, User $user): void
    {
        $query->where('kenh', 'truc_tuyen')->whereIn('don_vi_id', OrgUnit::queryVisibleTo($user)->select('id'));
    }

    /**
     * Dong ghi duoc so se-ri: moi may mot dong cua san pham co bao hanh.
     *
     * @return Collection<int, ChiTietDonHang>
     */
    public function dongNhapSeri(): Collection
    {
        return $this->chiTiet->loadMissing('bienThe.sanPham')
            ->filter(fn (ChiTietDonHang $dong): bool => $dong->so_luong === 1 && $dong->soThangBaoHanh() > 0);
    }

    public function ma(): string
    {
        return TienIch::ma($this->id);
    }
}
