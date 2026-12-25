<?php

namespace App\Models;

use App\Modules\NoiDung\Concerns\DangLenWeb;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use RalphJSmit\Laravel\SEO\Models\SEO;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * San pham trong danh muc chung; thu ban va luu kho la bien the.
 *
 * @property int $id
 * @property int|null $nhom_hang_id
 * @property string $ten
 * @property string $duong_dan
 * @property string|null $ten_thuoc_tinh_1
 * @property string|null $ten_thuoc_tinh_2
 * @property string $trang_thai ban_nhap, cho_duyet, da_dang
 * @property CarbonInterface|null $dang_luc
 * @property bool $dang_hoat_dong
 * @property int|null $anh_dai_dien_id
 */
#[Fillable(['nhom_hang_id', 'ten', 'duong_dan', 'mo_ta', 'ten_thuoc_tinh_1', 'ten_thuoc_tinh_2', 'so_thang_bao_hanh', 'thue_suat', 'dang_hoat_dong', 'trang_thai', 'dang_luc', 'anh_dai_dien_id'])]
class SanPham extends Model
{
    use DangLenWeb, LogsActivity;

    public const THUE_SUAT = ['0' => '0%', '5' => '5%', '8' => '8%', '10' => '10%', 'KCT' => 'Không chịu thuế', 'KKKNT' => 'Không kê khai, tính nộp thuế'];

    protected $table = 'san_pham';

    /** @var array<string, mixed> */
    protected $attributes = ['trang_thai' => 'ban_nhap'];

    protected function casts(): array
    {
        return ['dang_luc' => 'datetime', 'dang_hoat_dong' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Bien the bi xoa theo o co so du lieu; da co chung tu thi khong cho xoa san pham.
        static::deleting(fn (SanPham $sanPham): ?bool => $sanPham->bienThe->contains(fn (BienThe $bienThe): bool => $bienThe->coChungTu()) ? false : null);
        // Bang seo khong co khoa ngoai.
        static::deleted(function (SanPham $sanPham): void {
            $sanPham->seo()->delete();
        });
    }

    /** @return BelongsTo<NhomHang, $this> */
    public function nhomHang(): BelongsTo
    {
        return $this->belongsTo(NhomHang::class, 'nhom_hang_id');
    }

    /** @return HasMany<BienThe, $this> */
    public function bienThe(): HasMany
    {
        return $this->hasMany(BienThe::class, 'san_pham_id');
    }

    /** @return BelongsTo<Anh, $this> */
    public function anhDaiDien(): BelongsTo
    {
        return $this->belongsTo(Anh::class, 'anh_dai_dien_id');
    }

    /** @return BelongsToMany<Anh, $this> */
    public function boAnh(): BelongsToMany
    {
        return $this->belongsToMany(Anh::class, 'san_pham_anh', 'san_pham_id', 'anh_id')
            ->withPivot('thu_tu')
            ->orderByPivot('thu_tu');
    }

    /**
     * Tieu de va mo ta rieng cho may tim kiem; khong co dong nao thi lay tu san pham.
     * Khong dung trait HasSEO: no ghi them mot dong moi lan tao san pham (xem TheSeo).
     *
     * @return MorphOne<SEO, $this>
     */
    public function seo(): MorphOne
    {
        return $this->morphOne(SEO::class, 'model');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
