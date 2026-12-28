<?php

namespace App\Modules\BanTaiQuay\Models;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Yeu cau duyet giam gia o quay. Ghi qua DuyetGiamGia.
 *
 * @property int $id
 * @property int $don_vi_id
 * @property int $nguoi_gui_id
 * @property array<int, int> $gio
 * @property int $tien_hang
 * @property int $tien_giam
 * @property string $ly_do
 * @property string $trang_thai
 * @property int|null $nguoi_duyet_id
 * @property Carbon $created_at
 * @property-read OrgUnit $donVi
 * @property-read User $nguoiGui
 * @property-read User|null $nguoiDuyet
 */
class YeuCauGiamGia extends Model
{
    public const CON_MO = ['cho_duyet', 'da_duyet'];

    protected $table = 'yeu_cau_giam_gia';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['gio' => 'array', 'tien_hang' => 'integer', 'tien_giam' => 'integer'];
    }

    /** Bo cac yeu cau con mo cua mot thu ngan tai mot cua hang: da ban, xoa gio hoac dong ca. */
    public static function huyCua(int $nguoiGui, int $donVi): void
    {
        self::query()->where(['nguoi_gui_id' => $nguoiGui, 'don_vi_id' => $donVi])->whereIn('trang_thai', self::CON_MO)
            ->update(['trang_thai' => 'da_huy']);
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiGui(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_gui_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiDuyet(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_duyet_id');
    }
}
