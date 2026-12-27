<?php

namespace App\Modules\NoiDung\Models;

use App\Models\Anh;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Concerns\DangLenWeb;
use App\Modules\NoiDung\Support\NoiDungBaiViet;
use App\Modules\NoiDung\Support\TrangTinh;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use RalphJSmit\Laravel\SEO\Models\SEO;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Tin tuc (loai "bai_viet") hoac trang tinh (loai "trang"). Xoa la vao thung rac.
 *
 * @property int $id
 * @property string $loai
 * @property int $nguoi_viet_id
 * @property string $tieu_de
 * @property string $duong_dan
 * @property string|null $noi_dung HTML chua loc; hien ra thi dung noiDungHien()
 * @property int|null $anh_dai_dien_id
 * @property string $trang_thai ban_nhap, cho_duyet, da_dang
 * @property CarbonInterface|null $dang_luc
 * @property CarbonInterface|null $deleted_at
 */
#[Fillable(['loai', 'tieu_de', 'duong_dan', 'noi_dung', 'anh_dai_dien_id', 'trang_thai', 'dang_luc'])]
class BaiViet extends Model
{
    use DangLenWeb, LogsActivity, SoftDeletes;

    public const LOAI = ['bai_viet' => 'Tin tức', 'trang' => 'Trang tĩnh'];

    /** Bo loc HTML cua Filament cat bo phan vuot qua so byte nay. */
    public const NOI_DUNG_TOI_DA = 500_000;

    protected $table = 'bai_viet';

    /** @var array<string, mixed> */
    protected $attributes = ['loai' => 'bai_viet', 'trang_thai' => 'ban_nhap'];

    protected function casts(): array
    {
        return ['dang_luc' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (BaiViet $baiViet): void {
            $baiViet->nguoi_viet_id ??= (int) auth()->id();
        });

        static::saving(function (BaiViet $baiViet): void {
            if (strlen((string) $baiViet->noi_dung) > self::NOI_DUNG_TOI_DA) {
                throw ValidationException::withMessages(['noi_dung' => 'Nội dung quá dài. Hãy tách thành nhiều bài.']);
            }
        });

        // Trang tinh khong co chuyen muc: doi tu tin tuc sang thi go het.
        static::saved(function (BaiViet $baiViet): void {
            if ($baiViet->wasChanged('loai') && $baiViet->loai === 'trang') {
                $baiViet->chuyenMuc()->detach();
            }
        });

        // Lien ket chan trang doi ngay khi dang, go, doi ten, xoa hay khoi phuc.
        static::saved(fn () => TrangTinh::xoaDem());
        static::deleted(fn () => TrangTinh::xoaDem());
    }

    /**
     * Bai dang hien tren trang web; bai trong thung rac da bi SoftDeletes loai.
     *
     * @param  Builder<BaiViet>  $query
     */
    public function scopeDangHien(Builder $query): void
    {
        $query->where('trang_thai', 'da_dang')->where('dang_luc', '<=', now());
    }

    /** Ten duong dan cong khai theo loai bai. */
    public function tenDuongDan(): string
    {
        return $this->loai === 'trang' ? 'trang' : 'tin-tuc.bai';
    }

    /** Noi dung da loc, in thang ra trang duoc. */
    public function noiDungHien(): HtmlString
    {
        return new HtmlString(NoiDungBaiViet::hien($this->noi_dung));
    }

    /** @return BelongsToMany<ChuyenMuc, $this> */
    public function chuyenMuc(): BelongsToMany
    {
        return $this->belongsToMany(ChuyenMuc::class, 'bai_viet_chuyen_muc', 'bai_viet_id', 'chuyen_muc_id');
    }

    /** @return BelongsTo<Anh, $this> */
    public function anhDaiDien(): BelongsTo
    {
        return $this->belongsTo(Anh::class, 'anh_dai_dien_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiViet(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_viet_id');
    }

    /** @return MorphOne<SEO, $this> */
    public function seo(): MorphOne
    {
        return $this->morphOne(SEO::class, 'model');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
