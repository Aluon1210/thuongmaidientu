<?php

namespace App\Models;

use App\Modules\Nen\Models\OrgUnit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Don vi ban va luu kho. Da luu thi khong xoa qua ung dung, chi tat "dang ban".
 *
 * @property int $id
 * @property int $san_pham_id
 * @property string $ma_hang
 * @property string|null $ma_vach
 * @property string|null $thuoc_tinh_1
 * @property string|null $thuoc_tinh_2
 */
#[Fillable(['san_pham_id', 'ma_hang', 'ma_vach', 'thuoc_tinh_1', 'thuoc_tinh_2', 'anh_id', 'dang_hoat_dong'])]
class BienThe extends Model
{
    use LogsActivity;

    /** Moi bang co khoa ngoai toi bien_the. */
    public const BANG_CHUNG_TU = ['ton_kho', 'bien_dong_kho', 'chi_tiet_phieu_nhap_hang', 'chi_tiet_phieu_chuyen_kho', 'chi_tiet_phieu_kiem_ke', 'chi_tiet_don_hang'];

    protected $table = 'bien_the';

    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (): bool => false);
    }

    /** @return BelongsTo<SanPham, $this> */
    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }

    /** @return BelongsTo<Anh, $this> */
    public function anh(): BelongsTo
    {
        return $this->belongsTo(Anh::class, 'anh_id');
    }

    /** @return HasMany<GiaBanTheoNuoc, $this> */
    public function giaTheoNuoc(): HasMany
    {
        return $this->hasMany(GiaBanTheoNuoc::class, 'bien_the_id');
    }

    /** Gia ban o nuoc cua don vi (hoac ma nuoc); null = chua ban o nuoc do. */
    public function giaTai(OrgUnit|string $nuoc = 'VN'): ?int
    {
        $id = $nuoc instanceof OrgUnit ? $nuoc->quoc_gia_id : GiaBanTheoNuoc::idNuoc($nuoc);
        $gia = $this->giaTheoNuoc()->where('quoc_gia_id', $id)->value('gia_ban');

        return $gia === null ? null : (int) $gia;
    }

    public function coChungTu(): bool
    {
        foreach (self::BANG_CHUNG_TU as $bang) {
            if (DB::table($bang)->where('bien_the_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** Ma in tren tem va quet khi ban: ma vach, chua co thi ma hang. */
    public function maTem(): string
    {
        return $this->ma_vach ?: $this->ma_hang;
    }

    /** Nhan ngan de chon va nhap ton: "SP001-01 · 256GB / Đen". */
    public function nhan(): string
    {
        $thuocTinh = implode(' / ', array_filter([$this->thuoc_tinh_1, $this->thuoc_tinh_2]));

        return $this->ma_hang.($thuocTinh === '' ? '' : ' · '.$thuocTinh);
    }

    /** Ten san pham kem nhan bien the, dung trong cau bao loi. */
    public function tenDayDu(): string
    {
        return $this->sanPham->ten.' ('.$this->nhan().')';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
