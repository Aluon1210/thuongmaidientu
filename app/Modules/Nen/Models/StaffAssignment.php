<?php

namespace App\Modules\Nen\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Mot phan cong: nguoi nay lam vai tro nay o don vi nay.
 *
 * Doc thang bang model_has_roles cua spatie/laravel-permission (bat teams, team = don vi),
 * de lay duoc moi phan cong cua mot nguoi, bat ke dang chon don vi nao.
 * Quan he roles() cua spatie chi tra ve vai tro o don vi dang chon.
 *
 * @property string $model_type
 * @property int $model_id
 * @property int $role_id
 * @property int $org_unit_id
 * @property-read OrgUnit $orgUnit
 * @property-read Role $role
 */
#[Fillable(['org_unit_id', 'role_id'])]
class StaffAssignment extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    public function getTable(): string
    {
        return config('permission.table_names.model_has_roles');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<OrgUnit, $this>
     */
    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
