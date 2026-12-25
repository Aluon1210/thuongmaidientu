<?php

namespace App\Modules\BanTaiQuay\Models;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Ca lam cua mot nguoi tai mot cua hang; dong_luc trong = dang mo. Mo, dong qua App\Modules\BanTaiQuay\Actions\CaLamViec.
 *
 * @property int $id
 * @property int $don_vi_id
 * @property int $thu_ngan_id
 * @property int $tien_dau_ca
 * @property CarbonInterface $mo_luc
 * @property CarbonInterface|null $dong_luc
 * @property-read OrgUnit $donVi
 */
#[Fillable(['don_vi_id', 'thu_ngan_id', 'tien_dau_ca', 'mo_luc'])]
class CaLam extends Model
{
    use LogsActivity;

    protected $table = 'ca_lam';

    protected function casts(): array
    {
        return ['don_vi_id' => 'integer', 'thu_ngan_id' => 'integer', 'tien_dau_ca' => 'integer', 'mo_luc' => 'datetime', 'dong_luc' => 'datetime'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<User, $this> */
    public function thuNgan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'thu_ngan_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['don_vi_id', 'thu_ngan_id', 'tien_dau_ca', 'mo_luc', 'dong_luc'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
