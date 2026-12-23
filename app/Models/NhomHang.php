<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Nhom hang dung chung toan doanh nghiep; trang quan tri va trang web dung hai cap.
 *
 * @property int $id
 * @property int|null $nhom_cha_id
 * @property string $ten
 * @property string|null $duong_dan
 * @property-read NhomHang|null $cha
 */
#[Fillable(['nhom_cha_id', 'ten', 'duong_dan'])]
class NhomHang extends Model
{
    use LogsActivity;

    protected $table = 'nhom_hang';

    protected static function booted(): void
    {
        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::deleting(fn (NhomHang $nhom): ?bool => $nhom->con()->exists() || $nhom->sanPham()->exists() ? false : null);
    }

    /** @return BelongsTo<NhomHang, $this> */
    public function cha(): BelongsTo
    {
        return $this->belongsTo(self::class, 'nhom_cha_id');
    }

    /** @return HasMany<NhomHang, $this> */
    public function con(): HasMany
    {
        return $this->hasMany(self::class, 'nhom_cha_id');
    }

    /** @return HasMany<SanPham, $this> */
    public function sanPham(): HasMany
    {
        return $this->hasMany(SanPham::class, 'nhom_hang_id');
    }

    /**
     * [id => "Cha › Con"] cho o chon nhom cua san pham.
     *
     * @return array<int, string>
     */
    public static function luaChon(): array
    {
        return self::query()->with('cha')->get()
            ->mapWithKeys(fn (self $nhom): array => [$nhom->id => ($nhom->cha ? $nhom->cha->ten.' › ' : '').$nhom->ten])
            ->sort()
            ->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
