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
use Illuminate\Support\Facades\DB;

/**
 * Don hang. Man hinh quan tri chi lam viec voi don truc tuyen; doi trang thai qua App\Modules\DonTrucTuyen\Actions\XuLyDonHang.
 *
 * @property int $id
 * @property string $kenh
 * @property string $trang_thai cho_tra_tien, het_han (the WEB-03, cua hang khong thay), cho_xac_nhan, dang_giao, hoan_thanh, giao_that_bai, da_huy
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
    /** Don tra bang QR phai co tien trong chung nay phut (the WEB-03). */
    public const PHUT_CHO_TRA = 15;

    /** Trang thai don chua tra tien: chua phai viec cua cua hang. */
    public const CHUA_TRA = ['cho_tra_tien', 'het_han'];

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
        $query->where('kenh', 'truc_tuyen')->whereNotIn('trang_thai', self::CHUA_TRA)
            ->whereIn('don_vi_id', OrgUnit::queryVisibleTo($user)->select('id'));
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

    public function hanTra(): CarbonInterface
    {
        return $this->created_at->copy()->addMinutes(self::PHUT_CHO_TRA);
    }

    /** So tien khach da chuyen khoan truoc; 0 la tra khi nhan. */
    public function daTraTruoc(): int
    {
        return (int) DB::table('thanh_toan')
            ->where(['don_hang_id' => $this->id, 'hinh_thuc' => 'chuyen_khoan', 'trang_thai' => 'da_thanh_toan'])
            ->where('so_tien', '>', 0)->sum('so_tien');
    }

    /** Con khoan hoan cho duyet. */
    public function choHoan(): bool
    {
        return DB::table('thanh_toan')->where('don_hang_id', $this->id)->whereIn('trang_thai', ['cho_thanh_toan', 'da_duyet'])->where('so_tien', '<', 0)->exists();
    }

    public function ma(): string
    {
        return TienIch::ma($this->id);
    }
}
