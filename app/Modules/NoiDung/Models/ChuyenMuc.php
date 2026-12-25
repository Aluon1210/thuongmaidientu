<?php

namespace App\Modules\NoiDung\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Chuyen muc tin tuc, cha - con nhieu cap.
 *
 * @property int $id
 * @property int|null $chuyen_muc_cha_id
 * @property string $ten
 * @property string $duong_dan
 * @property-read ChuyenMuc|null $cha
 */
#[Fillable(['chuyen_muc_cha_id', 'ten', 'duong_dan'])]
class ChuyenMuc extends Model
{
    use LogsActivity;

    protected $table = 'chuyen_muc';

    protected static function booted(): void
    {
        static::saving(function (ChuyenMuc $muc): void {
            if ($muc->exists && $muc->chuyen_muc_cha_id !== null && ! array_key_exists($muc->chuyen_muc_cha_id, self::luaChon($muc->id))) {
                throw ValidationException::withMessages(['chuyen_muc_cha_id' => 'Không chọn được chính nó hay chuyên mục con của nó làm cha.']);
            }
        });

        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::deleting(fn (ChuyenMuc $muc): ?bool => $muc->lyDoKhongXoa() === null ? null : false);
    }

    /** @return BelongsTo<ChuyenMuc, $this> */
    public function cha(): BelongsTo
    {
        return $this->belongsTo(self::class, 'chuyen_muc_cha_id');
    }

    /** @return HasMany<ChuyenMuc, $this> */
    public function con(): HasMany
    {
        return $this->hasMany(self::class, 'chuyen_muc_cha_id');
    }

    /**
     * Khong gom bai trong thung rac, de ghep dangHien() ngoai trang web.
     *
     * @return BelongsToMany<BaiViet, $this>
     */
    public function baiViet(): BelongsToMany
    {
        return $this->belongsToMany(BaiViet::class, 'bai_viet_chuyen_muc', 'chuyen_muc_id', 'bai_viet_id');
    }

    public function lyDoKhongXoa(): ?string
    {
        if ($this->con()->exists()) {
            return 'Chuyên mục còn chuyên mục con.';
        }

        // Bai trong thung rac van tinh: khoi phuc lai thi bai can chuyen muc.
        $soBai = $this->baiViet()->withTrashed()->count();

        return $soBai === 0 ? null : "Chuyên mục còn {$soBai} bài viết (tính cả bài trong thùng rác).";
    }

    /**
     * [id => "Cha › Con"]. Truyen $boNhanh de bo chuyen muc do cung moi cap duoi no.
     *
     * @return array<int, string>
     */
    public static function luaChon(?int $boNhanh = null): array
    {
        $tatCa = self::query()->get(['id', 'chuyen_muc_cha_id', 'ten'])->keyBy('id');
        $ketQua = [];

        foreach ($tatCa as $muc) {
            $chuoi = [];

            for ($cap = $muc; $cap !== null && ! isset($chuoi[$cap->id]); $cap = $cap->chuyen_muc_cha_id === null ? null : $tatCa->get($cap->chuyen_muc_cha_id)) {
                $chuoi[$cap->id] = $cap->ten;
            }

            if ($boNhanh === null || ! isset($chuoi[$boNhanh])) {
                $ketQua[$muc->id] = implode(' › ', array_reverse($chuoi));
            }
        }

        asort($ketQua);

        return $ketQua;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
