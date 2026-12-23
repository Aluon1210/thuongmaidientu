<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
    use LogsActivity;

    public const TRANG_THAI = ['ban_nhap' => 'Bản nháp', 'cho_duyet' => 'Chờ duyệt', 'da_dang' => 'Đã đăng'];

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
        static::saving(function (SanPham $sanPham): void {
            if ($sanPham->trang_thai === 'da_dang' && $sanPham->dang_luc === null) {
                $sanPham->dang_luc = now();
            }
        });

        // Bien the bi xoa theo o co so du lieu; da co chung tu thi khong cho xoa san pham.
        static::deleting(fn (SanPham $sanPham): ?bool => $sanPham->bienThe->contains(fn (BienThe $bienThe): bool => $bienThe->coChungTu()) ? false : null);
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
