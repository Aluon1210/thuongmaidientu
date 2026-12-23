<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Album chi de sap xep anh trong trang quan tri. Xoa album thi anh van con.
 *
 * @property int $id
 * @property string $ten
 */
#[Fillable(['ten'])]
class AlbumAnh extends Model
{
    protected $table = 'album_anh';

    /** @return HasMany<Anh, $this> */
    public function anh(): HasMany
    {
        return $this->hasMany(Anh::class, 'album_anh_id');
    }
}
