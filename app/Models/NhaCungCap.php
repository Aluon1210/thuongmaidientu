<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Nha cung cap dung chung toan doanh nghiep. Ngung hop tac thi tat "dang_hoat_dong".
 *
 * @property int $id
 * @property string $ten
 * @property string|null $so_dien_thoai
 * @property string|null $dia_chi
 * @property string|null $ma_so_thue
 * @property string|null $ghi_chu
 * @property bool $dang_hoat_dong
 * @property-read int|null $con_no chi co khi nap bang kemCongNo()
 */
#[Fillable(['ten', 'so_dien_thoai', 'dia_chi', 'ma_so_thue', 'ghi_chu', 'dang_hoat_dong'])]
class NhaCungCap extends Model
{
    use LogsActivity;

    protected $table = 'nha_cung_cap';

    /** @var array<string, mixed> */
    protected $attributes = ['dang_hoat_dong' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean', 'con_no' => 'integer'];
    }

    protected static function booted(): void
    {
        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::deleting(fn (NhaCungCap $ncc): ?bool => $ncc->coChungTu() ? false : null);
    }

    public function coChungTu(): bool
    {
        return $this->phieuNhap()->exists() || $this->phieuChi()->exists();
    }

    /** @return HasMany<PhieuNhapHang, $this> */
    public function phieuNhap(): HasMany
    {
        return $this->hasMany(PhieuNhapHang::class, 'nha_cung_cap_id');
    }

    /** @return HasMany<PhieuChiNhaCungCap, $this> */
    public function phieuChi(): HasMany
    {
        return $this->hasMany(PhieuChiNhaCungCap::class, 'nha_cung_cap_id');
    }

    /**
     * Them cot con_no: phieu nhap hoan thanh (gom thue) tru phieu chi cua mot nuoc (null = moi nuoc), khong luu so du.
     * Chi hien cho nguoi duoc xem phieu chi.
     *
     * @param  Builder<NhaCungCap>  $query
     */
    #[Scope]
    protected function kemCongNo(Builder $query, ?int $nuocId = null): void
    {
        // Chi cong chung tu cua mot nuoc; nuoc null = moi nuoc. Viet Nam gom ca chung tu cu ghi o doanh nghiep.
        $trongNuoc = ' and (? is null or don_vi_id in (select d.id from org_units d, org_units n where n.id = ?'
            ." and (d.quoc_gia_id = n.id or (n.ma_quoc_gia = 'VN' and d.quoc_gia_id is null))))";

        $query->addSelect('nha_cung_cap.*')->selectRaw(
            "(select coalesce(sum(tong_tien), 0) from phieu_nhap_hang where phieu_nhap_hang.nha_cung_cap_id = nha_cung_cap.id and trang_thai = 'hoan_thanh'".$trongNuoc.')'
            .' - (select coalesce(sum(so_tien), 0) from phieu_chi_nha_cung_cap where phieu_chi_nha_cung_cap.nha_cung_cap_id = nha_cung_cap.id'.$trongNuoc.') as con_no',
            [$nuocId, $nuocId, $nuocId, $nuocId],
        );
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
